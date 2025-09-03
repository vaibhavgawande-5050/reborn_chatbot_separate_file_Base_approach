<?php

/**
 * Comprehensive Log Viewer for Chatbot System
 * View Turnstile, PHP errors, Gemini errors, device info, and session logs
 */

require_once '../api/v2/logger.php';

// Simple authentication
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    if (isset($_POST['password']) && $_POST['password'] === 'Vobbo@5050') {
        $_SESSION['admin_logged_in'] = true;
    } else {
?>
        <!DOCTYPE html>
        <html>

        <head>
            <title>Admin Login</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    background: #f0f0f0;
                    padding: 50px;
                }

                .login-form {
                    max-width: 300px;
                    margin: 0 auto;
                    background: white;
                    padding: 30px;
                    border-radius: 8px;
                }

                input {
                    width: 100%;
                    padding: 10px;
                    margin: 10px 0;
                    border: 1px solid #ddd;
                    border-radius: 4px;
                }

                button {
                    width: 100%;
                    padding: 12px;
                    background: #007cba;
                    color: white;
                    border: none;
                    border-radius: 4px;
                    cursor: pointer;
                }
            </style>
        </head>

        <body>
            <div class="login-form">
                <h2>Admin Login</h2>
                <form method="post">
                    <input type="password" name="password" placeholder="Enter admin password" required>
                    <button type="submit">Login</button>
                </form>
            </div>
        </body>

        </html>
<?php
        exit;
    }
}

$logger = new ChatbotLogger();

// Handle AJAX requests
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    $action = $_GET['action'] ?? '';
    $type = $_GET['type'] ?? '';
    $date = $_GET['date'] ?? date('Y-m-d');

    switch ($action) {
        case 'get_logs':
            $logFile = $logger->baseDir . '/' . $logger->logTypes[$type] . '/' . $date . '.json';
            if (file_exists($logFile)) {
                $logs = json_decode(file_get_contents($logFile), true) ?? [];
                echo json_encode(['success' => true, 'logs' => array_reverse($logs)]);
            } else {
                echo json_encode(['success' => false, 'message' => 'No logs found for this date']);
            }
            break;

        case 'get_stats':
            $stats = $logger->getLogStats();
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;

        case 'clean_logs':
            $days = intval($_GET['days'] ?? 30);
            $deleted = $logger->cleanOldLogs($days);
            echo json_encode(['success' => true, 'deleted_files' => $deleted]);
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chatbot Log Viewer</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        .controls {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .controls h3 {
            margin-bottom: 15px;
            color: #333;
        }

        .control-group {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        select,
        input,
        button {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }

        button {
            background: #007cba;
            color: white;
            cursor: pointer;
            border: none;
        }

        button:hover {
            background: #005a87;
        }

        button.danger {
            background: #dc3545;
        }

        button.danger:hover {
            background: #c82333;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
        }

        .stat-card h4 {
            color: #666;
            font-size: 12px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 24px;
            font-weight: bold;
            color: #007cba;
        }

        .log-container {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .log-header {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .log-content {
            max-height: 600px;
            overflow-y: auto;
        }

        .log-entry {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            font-family: 'Courier New', monospace;
            font-size: 12px;
        }

        .log-entry:hover {
            background: #f8f9fa;
        }

        .log-entry .timestamp {
            color: #666;
            font-weight: bold;
        }

        .log-entry .event {
            color: #007cba;
            font-weight: bold;
            margin: 0 10px;
        }

        .log-entry .error {
            color: #dc3545;
        }

        .log-entry .warning {
            color: #ffc107;
        }

        .log-entry .success {
            color: #28a745;
        }

        .log-entry .data {
            margin-top: 8px;
            padding: 8px;
            background: #f8f9fa;
            border-radius: 4px;
            white-space: pre-wrap;
            word-break: break-all;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #666;
        }

        .no-logs {
            text-align: center;
            padding: 40px;
            color: #999;
        }

        .refresh-btn {
            background: #28a745;
        }

        .refresh-btn:hover {
            background: #218838;
        }

        @media (max-width: 768px) {
            .control-group {
                flex-direction: column;
                align-items: stretch;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <h1>📊 Chatbot Log Viewer</h1>
        <p>Comprehensive monitoring for Turnstile, PHP errors, Gemini API, and system logs</p>
    </div>

    <div class="container">
        <!-- Controls -->
        <div class="controls">
            <h3>Log Controls</h3>
            <div class="control-group">
                <label>Log Type:</label>
                <select id="logType">
                    <option value="turnstile">🔐 Turnstile Logs</option>
                    <option value="php_errors">🐛 PHP Errors</option>
                    <option value="gemini_errors">🤖 Gemini API Errors</option>
                    <option value="device_info">📱 Device Info</option>
                    <option value="session">👤 Session Logs</option>
                    <option value="api_errors">🔌 API Errors</option>
                    <option value="security">🛡️ Security Logs</option>
                    <option value="performance">⚡ Performance Logs</option>
                </select>

                <label>Date:</label>
                <input type="date" id="logDate" value="<?php echo date('Y-m-d'); ?>">

                <button onclick="loadLogs()" class="refresh-btn">🔄 Load Logs</button>
                <button onclick="loadStats()">📊 Refresh Stats</button>
                <button onclick="cleanOldLogs()" class="danger">🗑️ Clean Old Logs</button>
            </div>
        </div>

        <!-- Statistics -->
        <div class="stats-grid" id="statsGrid">
            <div class="stat-card">
                <h4>Loading...</h4>
                <div class="number">-</div>
            </div>
        </div>

        <!-- Log Display -->
        <div class="log-container">
            <div class="log-header">
                <h3 id="logTitle">Select log type and date</h3>
                <span id="logCount">0 entries</span>
            </div>
            <div class="log-content" id="logContent">
                <div class="no-logs">Select a log type and date to view logs</div>
            </div>
        </div>
    </div>

    <script>
        let currentLogType = 'turnstile';
        let currentDate = '<?php echo date('Y-m-d'); ?>';

        // Load initial stats
        loadStats();

        function loadStats() {
            fetch('?ajax=1&action=get_stats')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayStats(data.stats);
                    }
                })
                .catch(error => {
                    console.error('Error loading stats:', error);
                });
        }

        function displayStats(stats) {
            const statsGrid = document.getElementById('statsGrid');
            statsGrid.innerHTML = '';

            const logTypes = {
                'turnstile': '🔐 Turnstile',
                'php_errors': '🐛 PHP Errors',
                'gemini_errors': '🤖 Gemini Errors',
                'device_info': '📱 Device Info',
                'session': '👤 Sessions',
                'api_errors': '🔌 API Errors',
                'security': '🛡️ Security',
                'performance': '⚡ Performance'
            };

            Object.keys(logTypes).forEach(type => {
                const stat = stats[type] || {
                    count: 0,
                    file_size: 0,
                    last_entry: null
                };
                const card = document.createElement('div');
                card.className = 'stat-card';
                card.innerHTML = `
                    <h4>${logTypes[type]}</h4>
                    <div class="number">${stat.count}</div>
                    <small>${formatFileSize(stat.file_size)}</small>
                `;
                statsGrid.appendChild(card);
            });
        }

        function loadLogs() {
            currentLogType = document.getElementById('logType').value;
            currentDate = document.getElementById('logDate').value;

            const logContent = document.getElementById('logContent');
            const logTitle = document.getElementById('logTitle');
            const logCount = document.getElementById('logCount');

            logContent.innerHTML = '<div class="loading">Loading logs...</div>';
            logTitle.textContent = `Loading ${currentLogType} logs for ${currentDate}`;

            fetch(`?ajax=1&action=get_logs&type=${currentLogType}&date=${currentDate}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayLogs(data.logs);
                        logTitle.textContent = `${getLogTypeTitle(currentLogType)} - ${currentDate}`;
                        logCount.textContent = `${data.logs.length} entries`;
                    } else {
                        logContent.innerHTML = `<div class="no-logs">${data.message}</div>`;
                        logTitle.textContent = `${getLogTypeTitle(currentLogType)} - ${currentDate}`;
                        logCount.textContent = '0 entries';
                    }
                })
                .catch(error => {
                    console.error('Error loading logs:', error);
                    logContent.innerHTML = '<div class="no-logs">Error loading logs</div>';
                });
        }

        function displayLogs(logs) {
            const logContent = document.getElementById('logContent');
            logContent.innerHTML = '';

            if (logs.length === 0) {
                logContent.innerHTML = '<div class="no-logs">No logs found for this date</div>';
                return;
            }

            logs.forEach(log => {
                const entry = document.createElement('div');
                entry.className = 'log-entry';

                let eventClass = '';
                if (log.event && log.event.includes('ERROR')) eventClass = 'error';
                else if (log.event && log.event.includes('WARNING')) eventClass = 'warning';
                else if (log.event && log.event.includes('SUCCESS')) eventClass = 'success';

                entry.innerHTML = `
                    <div>
                        <span class="timestamp">${log.timestamp}</span>
                        ${log.event ? `<span class="event ${eventClass}">${log.event}</span>` : ''}
                        ${log.error ? `<span class="event error">ERROR: ${log.error}</span>` : ''}
                        ${log.session_id ? `<span style="color: #6c757d;">Session: ${log.session_id}</span>` : ''}
                    </div>
                    ${log.data || log.device_info || log.security_data || log.metrics ? 
                        `<div class="data">${JSON.stringify(log.data || log.device_info || log.security_data || log.metrics || {}, null, 2)}</div>` : ''}
                `;

                logContent.appendChild(entry);
            });
        }

        function getLogTypeTitle(type) {
            const titles = {
                'turnstile': '🔐 Turnstile Logs',
                'php_errors': '🐛 PHP Errors',
                'gemini_errors': '🤖 Gemini API Errors',
                'device_info': '📱 Device Information',
                'session': '👤 Session Logs',
                'api_errors': '🔌 API Errors',
                'security': '🛡️ Security Logs',
                'performance': '⚡ Performance Logs'
            };
            return titles[type] || type;
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function cleanOldLogs() {
            if (confirm('Are you sure you want to clean logs older than 30 days?')) {
                fetch('?ajax=1&action=clean_logs&days=30')
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            alert(`Cleaned ${data.deleted_files.length} old log files`);
                            loadStats();
                        } else {
                            alert('Error cleaning logs');
                        }
                    })
                    .catch(error => {
                        console.error('Error cleaning logs:', error);
                        alert('Error cleaning logs');
                    });
            }
        }

        // Auto-refresh stats every 30 seconds
        setInterval(loadStats, 30000);
    </script>
</body>

</html>