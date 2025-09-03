<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

// Set timezone for India
date_default_timezone_set('Asia/Kolkata');

// Admin authentication (basic security)
function isValidAdmin()
{
    // In production, implement proper session-based authentication
    return true; // For now, allowing access
}

// Get date range based on filter
function getDateRange($filter, $fromDate = null, $toDate = null)
{
    $today = date('Y-m-d');
    $ranges = [];

    switch ($filter) {
        case 'today':
            $ranges['start'] = $today;
            $ranges['end'] = $today;
            break;
        case 'yesterday':
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $ranges['start'] = $yesterday;
            $ranges['end'] = $yesterday;
            break;
        case 'week':
            $ranges['start'] = date('Y-m-d', strtotime('-7 days'));
            $ranges['end'] = $today;
            break;
        case '15days':
            $ranges['start'] = date('Y-m-d', strtotime('-15 days'));
            $ranges['end'] = $today;
            break;
        case 'month':
            $ranges['start'] = date('Y-m-01');
            $ranges['end'] = $today;
            break;
        case 'year':
            $ranges['start'] = date('Y-01-01');
            $ranges['end'] = $today;
            break;
        case 'custom':
            $ranges['start'] = $fromDate ?: $today;
            $ranges['end'] = $toDate ?: $today;
            break;
        default:
            $ranges['start'] = $today;
            $ranges['end'] = $today;
    }

    return $ranges;
}

// Scan directory recursively for files
function scanDirectoryRecursive($dir, $extension = null)
{
    $files = [];

    if (!is_dir($dir)) {
        return $files;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );

    foreach ($iterator as $file) {
        if ($file->isFile()) {
            if ($extension === null || pathinfo($file->getFilename(), PATHINFO_EXTENSION) === $extension) {
                $files[] = $file->getPathname();
            }
        }
    }

    return $files;
}

// Get overview statistics
function getOverviewData()
{
    $stats = [
        'total_leads' => 0,
        'total_appointments' => 0,
        'total_conversations' => 0,
        'total_messages' => 0
    ];

    try {
        // Count leads
        $leadsFiles = scanDirectoryRecursive('chatbot_data/leads', 'json');
        $stats['total_leads'] = count($leadsFiles);

        // Count appointments
        $appointmentsFiles = scanDirectoryRecursive('chatbot_data/appointments', 'json');
        $stats['total_appointments'] = count($appointmentsFiles);

        // Count conversations and messages
        $conversationFiles = scanDirectoryRecursive('chatbot_data/conversations', 'json');
        $stats['total_conversations'] = count($conversationFiles);

        // Count total messages from all conversations
        foreach ($conversationFiles as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                $data = json_decode($content, true);

                // Handle both old and new conversation formats
                if (isset($data['conversation']) && is_array($data['conversation'])) {
                    // New format
                    $stats['total_messages'] += count($data['conversation']);
                } elseif (is_array($data)) {
                    // Old format
                    $stats['total_messages'] += count($data);
                }
            }
        }

        // Also count messages from root conversation files
        $rootConversationFiles = glob('chatbot_data/conversation_*.json');
        foreach ($rootConversationFiles as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                $data = json_decode($content, true);
                if (is_array($data)) {
                    $stats['total_messages'] += count($data);
                }
            }
        }
    } catch (Exception $e) {
        error_log("Error getting overview data: " . $e->getMessage());
    }

    return $stats;
}

// Get leads data with filtering
function getLeadsData($dateFilter, $fromDate = null, $toDate = null)
{
    $leads = [];
    $dateRange = getDateRange($dateFilter, $fromDate, $toDate);

    try {
        // Get all lead files
        $leadsFiles = scanDirectoryRecursive('chatbot_data/leads', 'json');

        foreach ($leadsFiles as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                $leadData = json_decode($content, true);

                if ($leadData && isset($leadData['created_at'])) {
                    $leadDate = date('Y-m-d', strtotime($leadData['created_at']));

                    // Check if lead falls within date range
                    if ($leadDate >= $dateRange['start'] && $leadDate <= $dateRange['end']) {
                        $leads[] = $leadData;
                    }
                }
            }
        }

        // Sort by created_at descending
        usort($leads, function ($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
    } catch (Exception $e) {
        error_log("Error getting leads data: " . $e->getMessage());
    }

    return [
        'leads' => $leads,
        'total_count' => count($leads),
        'date_range' => $dateRange
    ];
}

// Get appointments data with filtering
function getAppointmentsData($dateFilter, $fromDate = null, $toDate = null)
{
    $appointments = [];
    $dateRange = getDateRange($dateFilter, $fromDate, $toDate);

    try {
        // Get all appointment files
        $appointmentFiles = scanDirectoryRecursive('chatbot_data/appointments', 'json');

        foreach ($appointmentFiles as $file) {
            if (file_exists($file) && basename($file) !== 'appointment_log.json' && basename($file) !== 'appointments_index.json') {
                $content = file_get_contents($file);
                $appointmentData = json_decode($content, true);

                if ($appointmentData && isset($appointmentData['created_at'])) {
                    $appointmentDate = date('Y-m-d', strtotime($appointmentData['created_at']));

                    // Check if appointment falls within date range
                    if ($appointmentDate >= $dateRange['start'] && $appointmentDate <= $dateRange['end']) {
                        $appointments[] = $appointmentData;
                    }
                }
            }
        }

        // Sort by created_at descending
        usort($appointments, function ($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
    } catch (Exception $e) {
        error_log("Error getting appointments data: " . $e->getMessage());
    }

    return [
        'appointments' => $appointments,
        'total_count' => count($appointments),
        'date_range' => $dateRange
    ];
}

// Get conversations data with filtering
function getConversationsData($dateFilter, $fromDate = null, $toDate = null)
{
    $conversations = [];
    $dateRange = getDateRange($dateFilter, $fromDate, $toDate);

    try {
        // Get all conversation files
        $conversationFiles = scanDirectoryRecursive('chatbot_data/conversations', 'json');

        // Also include root conversation files
        $rootConversationFiles = glob('chatbot_data/conversation_*.json');
        $conversationFiles = array_merge($conversationFiles, $rootConversationFiles);

        foreach ($conversationFiles as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                $conversationData = json_decode($content, true);

                // Handle both old and new conversation formats
                if (is_array($conversationData) && !empty($conversationData)) {
                    $sessionId = '';
                    $messageCount = 0;
                    $lastActivity = '';
                    $deviceInfo = 'N/A';

                    // Check if it's new format (with session_id and conversation array)
                    if (isset($conversationData['session_id']) && isset($conversationData['conversation'])) {
                        $sessionId = $conversationData['session_id'];
                        $messages = $conversationData['conversation'];
                        $messageCount = count($messages);

                        if (!empty($messages)) {
                            $lastMessage = end($messages);
                            $lastActivity = $lastMessage['timestamp'] ?? $conversationData['last_updated'] ?? '';
                            $deviceInfo = $lastMessage['device_info'] ?? 'N/A';
                        }
                    } else {
                        // Old format - direct array of messages
                        if (preg_match('/conversation_(.+)\.json$/', basename($file), $matches)) {
                            $sessionId = $matches[1];
                        } elseif (preg_match('/session_(.+)\.json$/', basename($file), $matches)) {
                            $sessionId = $matches[1];
                        }

                        $messageCount = count($conversationData);
                        $lastMessage = end($conversationData);
                        $lastActivity = $lastMessage['timestamp'] ?? '';
                        $deviceInfo = $lastMessage['device_info'] ?? 'N/A';
                    }

                    if ($lastActivity) {
                        $conversationDate = date('Y-m-d', strtotime($lastActivity));

                        // Check if conversation falls within date range
                        if ($conversationDate >= $dateRange['start'] && $conversationDate <= $dateRange['end']) {
                            $conversations[] = [
                                'session_id' => $sessionId,
                                'message_count' => $messageCount,
                                'last_activity' => $lastActivity,
                                'device_info' => $deviceInfo,
                                'file_path' => $file
                            ];
                        }
                    }
                }
            }
        }

        // Sort by last activity descending
        usort($conversations, function ($a, $b) {
            return strtotime($b['last_activity']) - strtotime($a['last_activity']);
        });
    } catch (Exception $e) {
        error_log("Error getting conversations data: " . $e->getMessage());
    }

    return [
        'conversations' => $conversations,
        'total_count' => count($conversations),
        'total_messages' => array_sum(array_column($conversations, 'message_count')),
        'date_range' => $dateRange
    ];
}

// Get logs data with filtering
function getLogsData($dateFilter, $fromDate = null, $toDate = null, $logLevel = 'all')
{
    $logs = [];
    $dateRange = getDateRange($dateFilter, $fromDate, $toDate);

    try {
        // Get all log files
        $logFiles = scanDirectoryRecursive('chatbot_data/logs', 'log');

        foreach ($logFiles as $file) {
            if (file_exists($file)) {
                $content = file_get_contents($file);
                $lines = explode("\n", $content);

                foreach ($lines as $line) {
                    if (empty(trim($line))) continue;

                    // Parse log line format: [timestamp] [level] message
                    if (preg_match('/^\[([^\]]+)\]\s*\[([^\]]+)\]\s*(.+)$/', $line, $matches)) {
                        $timestamp = $matches[1];
                        $level = $matches[2];
                        $message = $matches[3];

                        $logDate = date('Y-m-d', strtotime($timestamp));

                        // Check date range and log level filter
                        if ($logDate >= $dateRange['start'] && $logDate <= $dateRange['end']) {
                            if ($logLevel === 'all' || strtoupper($level) === strtoupper($logLevel)) {
                                // Extract session ID if present
                                $sessionId = '';
                                if (preg_match('/Session:\s*([^\s|]+)/', $message, $sessionMatches)) {
                                    $sessionId = $sessionMatches[1];
                                }

                                $logs[] = [
                                    'timestamp' => $timestamp,
                                    'level' => $level,
                                    'message' => $message,
                                    'session_id' => $sessionId
                                ];
                            }
                        }
                    }
                }
            }
        }

        // Sort by timestamp descending
        usort($logs, function ($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });

        // Limit to last 1000 entries for performance
        $logs = array_slice($logs, 0, 1000);
    } catch (Exception $e) {
        error_log("Error getting logs data: " . $e->getMessage());
    }

    return [
        'logs' => $logs,
        'total_count' => count($logs),
        'date_range' => $dateRange
    ];
}

// Export data to CSV
function exportToCSV($data, $filename, $headers)
{
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Expires: 0');

    $output = fopen('php://output', 'w');

    // Write headers with proper escape parameter
    fputcsv($output, $headers, ',', '"', '\\');

    // Write data
    foreach ($data as $row) {
        $csvRow = [];
        foreach ($headers as $header) {
            $key = strtolower(str_replace(' ', '_', $header));
            $csvRow[] = $row[$key] ?? '';
        }
        fputcsv($output, $csvRow, ',', '"', '\\');
    }

    fclose($output);
    exit;
}

// View conversation details
function viewConversation($sessionId)
{
    try {
        // Find conversation file
        $conversationFiles = scanDirectoryRecursive('chatbot_data/conversations', 'json');
        $rootConversationFiles = glob('chatbot_data/conversation_*.json');
        $allFiles = array_merge($conversationFiles, $rootConversationFiles);

        $conversationData = null;
        $conversationInfo = null;

        foreach ($allFiles as $file) {
            if (strpos(basename($file), $sessionId) !== false) {
                $content = file_get_contents($file);
                $data = json_decode($content, true);

                // Check if it's new format (with session_id and conversation array)
                if (isset($data['session_id']) && isset($data['conversation'])) {
                    $conversationData = $data['conversation'];
                    $conversationInfo = $data;
                } else {
                    // Old format - direct array of messages
                    $conversationData = $data;
                    $conversationInfo = [
                        'session_id' => $sessionId,
                        'date' => date('Y-m-d'),
                        'created_at' => 'N/A',
                        'last_updated' => 'N/A'
                    ];
                }
                break;
            }
        }

        if (!$conversationData) {
            echo "<h1>Conversation not found</h1>";
            exit;
        }

        // Display conversation in enhanced chatbot format
        echo "<!DOCTYPE html>
        <html lang='en'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Conversation Details - $sessionId</title>
            <link href='https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css' rel='stylesheet'>
            <style>
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }

                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: linear-gradient(135deg, #1e1e2e 0%, #2d2d44 100%);
                    color: #e0e0e0;
                    min-height: 100vh;
                    padding: 20px;
                }

                .chat-container {
                    max-width: 900px;
                    margin: 0 auto;
                    background: rgba(45, 45, 68, 0.95);
                    border-radius: 15px;
                    box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
                    backdrop-filter: blur(10px);
                    border: 1px solid rgba(255, 255, 255, 0.1);
                    overflow: hidden;
                }

                .chat-header {
                    background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
                    padding: 25px;
                    color: white;
                    text-align: center;
                    position: relative;
                }

                .chat-header h1 {
                    font-size: 24px;
                    margin-bottom: 10px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 10px;
                }

                .session-info {
                    background: rgba(255, 255, 255, 0.1);
                    padding: 15px;
                    border-radius: 10px;
                    margin-top: 15px;
                }

                .stats-grid {
                    display: grid;
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                    gap: 15px;
                    margin-top: 15px;
                }

                .stat-item {
                    background: rgba(255, 255, 255, 0.1);
                    padding: 12px;
                    border-radius: 8px;
                    text-align: center;
                    backdrop-filter: blur(5px);
                }

                .stat-value {
                    font-size: 18px;
                    font-weight: bold;
                    color: #fff;
                }

                .stat-label {
                    font-size: 12px;
                    opacity: 0.9;
                    margin-top: 4px;
                }

                .chat-messages {
                    padding: 30px;
                    max-height: 70vh;
                    overflow-y: auto;
                    background: rgba(30, 30, 46, 0.5);
                }

                .message-group {
                    margin-bottom: 25px;
                    animation: fadeInUp 0.3s ease-out;
                }

                .user-message {
                    display: flex;
                    justify-content: flex-end;
                    margin-bottom: 15px;
                }

                .user-bubble {
                    background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
                    color: white;
                    padding: 15px 20px;
                    border-radius: 20px 20px 5px 20px;
                    max-width: 70%;
                    box-shadow: 0 4px 12px rgba(76, 175, 80, 0.3);
                    position: relative;
                }

                .user-bubble::after {
                    content: '';
                    position: absolute;
                    bottom: 0;
                    right: -8px;
                    width: 0;
                    height: 0;
                    border: 8px solid transparent;
                    border-top-color: #45a049;
                    border-right: 0;
                    margin-bottom: -8px;
                }

                .bot-message {
                    display: flex;
                    justify-content: flex-start;
                    margin-bottom: 15px;
                }

                .bot-bubble {
                    background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
                    color: white;
                    padding: 15px 20px;
                    border-radius: 20px 20px 20px 5px;
                    max-width: 75%;
                    box-shadow: 0 4px 12px rgba(33, 150, 243, 0.3);
                    position: relative;
                }

                .bot-bubble::after {
                    content: '';
                    position: absolute;
                    bottom: 0;
                    left: -8px;
                    width: 0;
                    height: 0;
                    border: 8px solid transparent;
                    border-top-color: #1976D2;
                    border-left: 0;
                    margin-bottom: -8px;
                }

                .message-header {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    margin-bottom: 8px;
                    font-weight: 600;
                    font-size: 14px;
                }

                .message-content {
                    line-height: 1.6;
                    font-size: 15px;
                    word-wrap: break-word;
                }

                .message-footer {
                    margin-top: 10px;
                    font-size: 11px;
                    opacity: 0.8;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    flex-wrap: wrap;
                }

                .timestamp {
                    display: flex;
                    align-items: center;
                    gap: 4px;
                }

                .device-info {
                    display: flex;
                    align-items: center;
                    gap: 4px;
                }

                .message-id {
                    font-family: monospace;
                    background: rgba(255, 255, 255, 0.1);
                    padding: 2px 6px;
                    border-radius: 4px;
                    font-size: 10px;
                }

                .user-avatar {
                    width: 35px;
                    height: 35px;
                    background: linear-gradient(135deg, #4CAF50, #45a049);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin-left: 10px;
                    flex-shrink: 0;
                }

                .bot-avatar {
                    width: 35px;
                    height: 35px;
                    background: linear-gradient(135deg, #2196F3, #1976D2);
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    margin-right: 10px;
                    flex-shrink: 0;
                }

                .scroll-to-bottom {
                    position: fixed;
                    bottom: 30px;
                    right: 30px;
                    background: #4CAF50;
                    color: white;
                    border: none;
                    border-radius: 50%;
                    width: 50px;
                    height: 50px;
                    cursor: pointer;
                    box-shadow: 0 4px 12px rgba(76, 175, 80, 0.4);
                    transition: all 0.3s ease;
                    z-index: 1000;
                }

                .scroll-to-bottom:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 6px 16px rgba(76, 175, 80, 0.6);
                }

                .export-btn {
                    position: absolute;
                    top: 20px;
                    right: 20px;
                    background: rgba(255, 255, 255, 0.2);
                    color: white;
                    border: none;
                    padding: 8px 16px;
                    border-radius: 20px;
                    cursor: pointer;
                    transition: all 0.3s ease;
                    font-size: 12px;
                }

                .export-btn:hover {
                    background: rgba(255, 255, 255, 0.3);
                }

                @keyframes fadeInUp {
                    from {
                        opacity: 0;
                        transform: translateY(20px);
                    }
                    to {
                        opacity: 1;
                        transform: translateY(0);
                    }
                }

                /* Custom scrollbar */
                .chat-messages::-webkit-scrollbar {
                    width: 8px;
                }

                .chat-messages::-webkit-scrollbar-track {
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 4px;
                }

                .chat-messages::-webkit-scrollbar-thumb {
                    background: rgba(76, 175, 80, 0.6);
                    border-radius: 4px;
                }

                .chat-messages::-webkit-scrollbar-thumb:hover {
                    background: rgba(76, 175, 80, 0.8);
                }

                @media (max-width: 768px) {
                    body {
                        padding: 10px;
                    }
                    
                    .chat-container {
                        margin: 0;
                    }
                    
                    .user-bubble, .bot-bubble {
                        max-width: 85%;
                    }
                    
                    .stats-grid {
                        grid-template-columns: 1fr 1fr;
                    }
                }
            </style>
        </head>
        <body>
            <div class='chat-container'>
                <div class='chat-header'>
                    <button class='export-btn' onclick='exportConversation()'>
                        <i class='fas fa-download'></i> Export
                    </button>
                    <h1>
                        <i class='fas fa-comments'></i>
                        Conversation Details
                    </h1>
                    <div class='session-info'>
                        <strong>Session ID:</strong> " . htmlspecialchars($conversationInfo['session_id']) . "
                    </div>
                    <div class='stats-grid'>
                        <div class='stat-item'>
                            <div class='stat-value'>" . count($conversationData) . "</div>
                            <div class='stat-label'>Total Messages</div>
                        </div>
                        <div class='stat-item'>
                            <div class='stat-value'>" . ($conversationInfo['date'] ?? 'N/A') . "</div>
                            <div class='stat-label'>Date</div>
                        </div>
                        <div class='stat-item'>
                            <div class='stat-value'>" . ($conversationInfo['created_at'] ?? 'N/A') . "</div>
                            <div class='stat-label'>Started</div>
                        </div>
                        <div class='stat-item'>
                            <div class='stat-value'>" . ($conversationInfo['last_updated'] ?? 'N/A') . "</div>
                            <div class='stat-label'>Last Updated</div>
                        </div>
                    </div>
                </div>
                
                <div class='chat-messages' id='chatMessages'>";

        foreach ($conversationData as $index => $message) {
            if (isset($message['user']) && !empty($message['user'])) {
                $userName = $message['user_name'] ?? 'User';
                $deviceIcon = 'fas fa-desktop';
                if (strpos($message['device_info'] ?? '', 'Mobile') !== false) {
                    $deviceIcon = 'fas fa-mobile-alt';
                } elseif (strpos($message['device_info'] ?? '', 'Tablet') !== false) {
                    $deviceIcon = 'fas fa-tablet-alt';
                }

                echo "<div class='message-group'>
                    <div class='user-message'>
                        <div class='user-bubble'>
                            <div class='message-header'>
                                <i class='fas fa-user'></i>
                                " . htmlspecialchars($userName) . "
                            </div>
                            <div class='message-content'>" . nl2br(htmlspecialchars($message['user'])) . "</div>
                            <div class='message-footer'>
                                <div class='timestamp'>
                                    <i class='fas fa-clock'></i>
                                    " . ($message['timestamp'] ?? 'N/A') . "
                                </div>
                                <div class='device-info'>
                                    <i class='$deviceIcon'></i>
                                    " . ($message['device_info'] ?? 'N/A') . "
                                </div>
                                <div class='message-id'>
                                    #" . ($message['message_count'] ?? $index + 1) . "
                                </div>
                            </div>
                        </div>
                        <div class='user-avatar'>
                            <i class='fas fa-user'></i>
                        </div>
                    </div>";
            }

            if (isset($message['assistant']) && !empty($message['assistant'])) {
                echo "<div class='bot-message'>
                        <div class='bot-avatar'>
                            <i class='fas fa-robot'></i>
                        </div>
                        <div class='bot-bubble'>
                            <div class='message-header'>
                                <i class='fas fa-robot'></i>
                                Reborn Assistant
                            </div>
                            <div class='message-content'>" . nl2br(htmlspecialchars($message['assistant'])) . "</div>
                            <div class='message-footer'>
                                <div class='timestamp'>
                                    <i class='fas fa-clock'></i>
                                    " . ($message['timestamp'] ?? 'N/A') . "
                                </div>
                                <div class='message-id'>
                                    ID: " . substr($message['id'] ?? 'N/A', 0, 12) . "...
                                </div>
                            </div>
                        </div>
                    </div>
                </div>";
            }
        }

        echo "</div>
            </div>
            
            <button class='scroll-to-bottom' onclick='scrollToBottom()' id='scrollBtn' style='display: none;'>
                <i class='fas fa-arrow-down'></i>
            </button>

            <script>
                // Auto-scroll to bottom on load
                window.addEventListener('load', function() {
                    scrollToBottom();
                });

                // Show/hide scroll to bottom button
                const chatMessages = document.getElementById('chatMessages');
                const scrollBtn = document.getElementById('scrollBtn');

                chatMessages.addEventListener('scroll', function() {
                    const isScrolledToBottom = chatMessages.scrollHeight - chatMessages.clientHeight <= chatMessages.scrollTop + 1;
                    scrollBtn.style.display = isScrolledToBottom ? 'none' : 'block';
                });

                function scrollToBottom() {
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                }

                function exportConversation() {
                    const sessionId = '" . htmlspecialchars($conversationInfo['session_id']) . "';
                    const conversationData = " . json_encode($conversationData, JSON_UNESCAPED_UNICODE) . ";
                    
                    // Create CSV content
                    let csvContent = 'Message Type,User Name,Message Content,Timestamp,Device Info,Message ID\\n';
                    
                    conversationData.forEach(function(message, index) {
                        if (message.user) {
                            const userName = (message.user_name || 'User').replace(/\"/g, '\"\"');
                            const userMessage = message.user.replace(/\"/g, '\"\"').replace(/\\n/g, ' ');
                            const timestamp = message.timestamp || 'N/A';
                            const deviceInfo = (message.device_info || 'N/A').replace(/\"/g, '\"\"');
                            const messageId = message.id || 'N/A';
                            
                            csvContent += '\"User\",\"' + userName + '\",\"' + userMessage + '\",\"' + timestamp + '\",\"' + deviceInfo + '\",\"' + messageId + '\"\\n';
                        }
                        
                        if (message.assistant) {
                            const botMessage = message.assistant.replace(/\"/g, '\"\"').replace(/\\n/g, ' ');
                            const timestamp = message.timestamp || 'N/A';
                            const messageId = message.id || 'N/A';
                            
                            csvContent += '\"Assistant\",\"Reborn Assistant\",\"' + botMessage + '\",\"' + timestamp + '\",\"N/A\",\"' + messageId + '\"\\n';
                        }
                    });
                    
                    // Download CSV
                    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                    const link = document.createElement('a');
                    const url = URL.createObjectURL(blob);
                    link.setAttribute('href', url);
                    link.setAttribute('download', 'conversation_' + sessionId + '_' + new Date().toISOString().slice(0, 10) + '.csv');
                    link.style.visibility = 'hidden';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }

                // Add smooth scrolling animation
                function smoothScrollToBottom() {
                    chatMessages.scrollTo({
                        top: chatMessages.scrollHeight,
                        behavior: 'smooth'
                    });
                }

                // Add keyboard shortcuts
                document.addEventListener('keydown', function(e) {
                    if (e.key === 'End') {
                        e.preventDefault();
                        smoothScrollToBottom();
                    } else if (e.key === 'Home') {
                        e.preventDefault();
                        chatMessages.scrollTo({
                            top: 0,
                            behavior: 'smooth'
                        });
                    }
                });

                // Add message highlighting on click
                document.querySelectorAll('.user-bubble, .bot-bubble').forEach(function(bubble) {
                    bubble.addEventListener('click', function() {
                        // Remove previous highlights
                        document.querySelectorAll('.highlighted').forEach(function(el) {
                            el.classList.remove('highlighted');
                        });
                        
                        // Add highlight to clicked message
                        this.classList.add('highlighted');
                        
                        // Remove highlight after 2 seconds
                        setTimeout(() => {
                            this.classList.remove('highlighted');
                        }, 2000);
                    });
                });

                // Add CSS for highlighting
                const style = document.createElement('style');
                style.textContent = `
                    .highlighted {
                        transform: scale(1.02);
                        box-shadow: 0 8px 25px rgba(255, 255, 255, 0.2) !important;
                        transition: all 0.3s ease;
                    }
                `;
                document.head.appendChild(style);

                // Add loading animation for messages
                const messages = document.querySelectorAll('.message-group');
                messages.forEach(function(message, index) {
                    message.style.animationDelay = (index * 0.1) + 's';
                });
            </script>
        </body>
        </html>";
        exit;
    } catch (Exception $e) {
        echo "<h1>Error loading conversation</h1><p>" . $e->getMessage() . "</p>";
        exit;
    }
}

// Get conversation data for modal display
function getConversationDataForModal($sessionId)
{
    try {
        // Find conversation file
        $conversationFiles = scanDirectoryRecursive('chatbot_data/conversations', 'json');
        $rootConversationFiles = glob('chatbot_data/conversation_*.json');
        $allFiles = array_merge($conversationFiles, $rootConversationFiles);

        $conversationData = null;
        $conversationInfo = null;

        foreach ($allFiles as $file) {
            if (strpos(basename($file), $sessionId) !== false) {
                $content = file_get_contents($file);
                $data = json_decode($content, true);

                // Check if it's new format (with session_id and conversation array)
                if (isset($data['session_id']) && isset($data['conversation'])) {
                    $conversationData = $data['conversation'];
                    $conversationInfo = $data;
                } else {
                    // Old format - direct array of messages
                    $conversationData = $data;
                    $conversationInfo = [
                        'session_id' => $sessionId,
                        'date' => date('Y-m-d'),
                        'created_at' => 'N/A',
                        'last_updated' => 'N/A'
                    ];
                }
                break;
            }
        }

        if (!$conversationData) {
            echo json_encode(['error' => 'Conversation not found']);
            return;
        }

        echo json_encode([
            'session_id' => $conversationInfo['session_id'],
            'date' => $conversationInfo['date'] ?? 'N/A',
            'created_at' => $conversationInfo['created_at'] ?? 'N/A',
            'last_updated' => $conversationInfo['last_updated'] ?? 'N/A',
            'conversation' => $conversationData,
            'total_messages' => count($conversationData)
        ]);
    } catch (Exception $e) {
        echo json_encode(['error' => 'Error loading conversation: ' . $e->getMessage()]);
    }
}

// Main API handler
if (!isValidAdmin()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'overview':
        echo json_encode(getOverviewData());
        break;

    case 'leads':
        $dateFilter = $_GET['date_filter'] ?? 'today';
        $fromDate = $_GET['from_date'] ?? null;
        $toDate = $_GET['to_date'] ?? null;
        echo json_encode(getLeadsData($dateFilter, $fromDate, $toDate));
        break;

    case 'appointments':
        $dateFilter = $_GET['date_filter'] ?? 'today';
        $fromDate = $_GET['from_date'] ?? null;
        $toDate = $_GET['to_date'] ?? null;
        echo json_encode(getAppointmentsData($dateFilter, $fromDate, $toDate));
        break;

    case 'conversations':
        $dateFilter = $_GET['date_filter'] ?? 'today';
        $fromDate = $_GET['from_date'] ?? null;
        $toDate = $_GET['to_date'] ?? null;
        echo json_encode(getConversationsData($dateFilter, $fromDate, $toDate));
        break;

    case 'logs':
        $dateFilter = $_GET['date_filter'] ?? 'today';
        $fromDate = $_GET['from_date'] ?? null;
        $toDate = $_GET['to_date'] ?? null;
        $logLevel = $_GET['log_level'] ?? 'all';
        echo json_encode(getLogsData($dateFilter, $fromDate, $toDate, $logLevel));
        break;

    case 'export_leads':
        $dateFilter = $_GET['date_filter'] ?? 'today';
        $fromDate = $_GET['from_date'] ?? null;
        $toDate = $_GET['to_date'] ?? null;
        $data = getLeadsData($dateFilter, $fromDate, $toDate);
        $filename = 'leads_' . date('Y-m-d_H-i-s') . '.csv';
        $headers = ['Name', 'Mobile', 'Created At', 'Status', 'Source', 'Device Info', 'IP Address'];
        exportToCSV($data['leads'], $filename, $headers);
        break;

    case 'export_appointments':
        $dateFilter = $_GET['date_filter'] ?? 'today';
        $fromDate = $_GET['from_date'] ?? null;
        $toDate = $_GET['to_date'] ?? null;
        $data = getAppointmentsData($dateFilter, $fromDate, $toDate);
        $filename = 'appointments_' . date('Y-m-d_H-i-s') . '.csv';
        $headers = ['Full Name', 'Mobile', 'Email', 'Appointment Date', 'Created At', 'Status', 'IP Address'];
        exportToCSV($data['appointments'], $filename, $headers);
        break;

    case 'export_conversations':
        $dateFilter = $_GET['date_filter'] ?? 'today';
        $fromDate = $_GET['from_date'] ?? null;
        $toDate = $_GET['to_date'] ?? null;
        $data = getConversationsData($dateFilter, $fromDate, $toDate);
        $filename = 'conversations_' . date('Y-m-d_H-i-s') . '.csv';
        $headers = ['Session ID', 'Message Count', 'Last Activity', 'Device Info'];
        exportToCSV($data['conversations'], $filename, $headers);
        break;

    case 'export_logs':
        $dateFilter = $_GET['date_filter'] ?? 'today';
        $fromDate = $_GET['from_date'] ?? null;
        $toDate = $_GET['to_date'] ?? null;
        $logLevel = $_GET['log_level'] ?? 'all';
        $data = getLogsData($dateFilter, $fromDate, $toDate, $logLevel);
        $filename = 'logs_' . date('Y-m-d_H-i-s') . '.csv';
        $headers = ['Timestamp', 'Level', 'Message', 'Session ID'];
        exportToCSV($data['logs'], $filename, $headers);
        break;

    case 'view_conversation':
        $sessionId = $_GET['session_id'] ?? '';
        if ($sessionId) {
            viewConversation($sessionId);
        } else {
            echo "<h1>Session ID required</h1>";
        }
        break;

    case 'get_conversation_data':
        $sessionId = $_GET['session_id'] ?? '';
        if ($sessionId) {
            getConversationDataForModal($sessionId);
        } else {
            echo json_encode(['error' => 'Session ID required']);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}
