<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>General Log Viewer - Chatbot Admin</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .header p {
            opacity: 0.9;
            font-size: 1.1em;
        }

        .controls {
            padding: 30px;
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
        }

        .control-group {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .control-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .control-item label {
            font-weight: 600;
            color: #495057;
        }

        .control-item select,
        .control-item input {
            padding: 10px;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.3s;
        }

        .control-item select:focus,
        .control-item input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            padding: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            border-left: 4px solid #667eea;
        }

        .stat-card h3 {
            color: #495057;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
        }

        .stat-card .value {
            font-size: 2.5em;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-card .label {
            color: #6c757d;
            font-size: 0.9em;
        }

        .logs-container {
            padding: 30px;
        }

        .log-entry {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 15px;
            overflow: hidden;
        }

        .log-header {
            padding: 15px 20px;
            background: white;
            border-bottom: 1px solid #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
        }

        .log-header:hover {
            background: #f1f3f4;
        }

        .log-level {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
        }

        .log-level.info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .log-level.warning {
            background: #fff3cd;
            color: #856404;
        }

        .log-level.error {
            background: #f8d7da;
            color: #721c24;
        }

        .log-level.debug {
            background: #d4edda;
            color: #155724;
        }

        .log-content {
            padding: 20px;
            display: none;
        }

        .log-content.show {
            display: block;
        }

        .log-data {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
            overflow-x: auto;
            margin-top: 15px;
        }

        .no-logs {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .no-logs i {
            font-size: 4em;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .loading {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 20px;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        .auto-refresh {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .auto-refresh input[type="checkbox"] {
            transform: scale(1.2);
        }

        @media (max-width: 768px) {
            .control-group {
                flex-direction: column;
                align-items: stretch;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .log-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>📊 General Log Viewer</h1>
            <p>Comprehensive logging system for chatbot monitoring</p>
        </div>

        <div class="controls">
            <div class="control-group">
                <div class="control-item">
                    <label for="logDate">Date</label>
                    <input type="date" id="logDate" value="<?php echo date('Y-m-d'); ?>">
                </div>

                <div class="control-item">
                    <label for="logType">Log Type</label>
                    <select id="logType">
                        <option value="">All Types</option>
                        <option value="system">System Events</option>
                        <option value="user">User Activities</option>
                        <option value="error">Error Logs</option>
                        <option value="performance">Performance Metrics</option>
                        <option value="security">Security Events</option>
                        <option value="api">API Calls</option>
                        <option value="turnstile">Turnstile Events</option>
                        <option value="debug">Debug Information</option>
                    </select>
                </div>

                <div class="control-item">
                    <label for="logLevel">Level</label>
                    <select id="logLevel">
                        <option value="">All Levels</option>
                        <option value="INFO">Info</option>
                        <option value="WARNING">Warning</option>
                        <option value="ERROR">Error</option>
                        <option value="DEBUG">Debug</option>
                    </select>
                </div>

                <div class="control-item">
                    <label for="logLimit">Limit</label>
                    <select id="logLimit">
                        <option value="50">50 entries</option>
                        <option value="100" selected>100 entries</option>
                        <option value="200">200 entries</option>
                        <option value="500">500 entries</option>
                    </select>
                </div>

                <div class="control-item">
                    <label>&nbsp;</label>
                    <button class="btn btn-primary" onclick="loadLogs()">🔍 Load Logs</button>
                </div>

                <div class="control-item auto-refresh">
                    <input type="checkbox" id="autoRefresh">
                    <label for="autoRefresh">Auto-refresh (30s)</label>
                </div>
            </div>
        </div>

        <div class="stats-grid" id="statsGrid">
            <!-- Stats will be loaded here -->
        </div>

        <div class="logs-container">
            <div id="logsContent">
                <div class="loading">
                    <div class="spinner"></div>
                    <p>Loading logs...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        let autoRefreshInterval = null;

        // Load logs on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadLogs();
            loadStats();

            // Setup auto-refresh
            document.getElementById('autoRefresh').addEventListener('change', function() {
                if (this.checked) {
                    autoRefreshInterval = setInterval(() => {
                        loadLogs();
                        loadStats();
                    }, 30000);
                } else {
                    if (autoRefreshInterval) {
                        clearInterval(autoRefreshInterval);
                        autoRefreshInterval = null;
                    }
                }
            });
        });

        async function loadLogs() {
            const date = document.getElementById('logDate').value;
            const type = document.getElementById('logType').value;
            const level = document.getElementById('logLevel').value;
            const limit = document.getElementById('logLimit').value;

            const logsContent = document.getElementById('logsContent');
            logsContent.innerHTML = '<div class="loading"><div class="spinner"></div><p>Loading logs...</p></div>';

            try {
                const params = new URLSearchParams({
                    action: 'get_logs',
                    date: date,
                    type: type,
                    level: level,
                    limit: limit
                });

                const response = await fetch('log_api.php?' + params);
                const data = await response.json();

                if (data.success) {
                    displayLogs(data.logs);
                } else {
                    logsContent.innerHTML = `<div class="no-logs"><i>❌</i><h3>Error loading logs</h3><p>${data.error}</p></div>`;
                }
            } catch (error) {
                logsContent.innerHTML = `<div class="no-logs"><i>❌</i><h3>Error loading logs</h3><p>${error.message}</p></div>`;
            }
        }

        async function loadStats() {
            const date = document.getElementById('logDate').value;

            try {
                const params = new URLSearchParams({
                    action: 'get_stats',
                    date: date
                });

                const response = await fetch('log_api.php?' + params);
                const data = await response.json();

                if (data.success) {
                    displayStats(data.stats);
                }
            } catch (error) {
                console.error('Error loading stats:', error);
            }
        }

        function displayLogs(logs) {
            const logsContent = document.getElementById('logsContent');

            if (!logs || logs.length === 0) {
                logsContent.innerHTML = '<div class="no-logs"><i>📝</i><h3>No logs found</h3><p>No log entries found for the selected criteria.</p></div>';
                return;
            }

            let html = '';
            logs.forEach((log, index) => {
                const levelClass = log.level ? log.level.toLowerCase() : 'info';
                const timestamp = new Date(log.timestamp).toLocaleString();

                html += `
                    <div class="log-entry">
                        <div class="log-header" onclick="toggleLogContent(${index})">
                            <div>
                                <strong>${log.message}</strong>
                                <div style="font-size: 0.9em; color: #6c757d; margin-top: 5px;">
                                    ${timestamp} | Type: ${log.type || 'Unknown'} | Session: ${log.session_id || 'N/A'}
                                </div>
                            </div>
                            <div>
                                <span class="log-level ${levelClass}">${log.level || 'INFO'}</span>
                            </div>
                        </div>
                        <div class="log-content" id="logContent${index}">
                            ${log.data && Object.keys(log.data).length > 0 ? 
                                `<div><strong>Data:</strong><div class="log-data">${JSON.stringify(log.data, null, 2)}</div></div>` : 
                                ''
                            }
                            ${log.context && Object.keys(log.context).length > 0 ? 
                                `<div><strong>Context:</strong><div class="log-data">${JSON.stringify(log.context, null, 2)}</div></div>` : 
                                ''
                            }
                        </div>
                    </div>
                `;
            });

            logsContent.innerHTML = html;
        }

        function displayStats(stats) {
            const statsGrid = document.getElementById('statsGrid');

            let html = `
                <div class="stat-card">
                    <h3>Total Logs</h3>
                    <div class="value">${stats.total_logs || 0}</div>
                    <div class="label">All log entries</div>
                </div>
            `;

            // By type
            if (stats.by_type) {
                Object.entries(stats.by_type).forEach(([type, count]) => {
                    html += `
                        <div class="stat-card">
                            <h3>${type.charAt(0).toUpperCase() + type.slice(1)}</h3>
                            <div class="value">${count}</div>
                            <div class="label">${type} logs</div>
                        </div>
                    `;
                });
            }

            // By level
            if (stats.by_level) {
                Object.entries(stats.by_level).forEach(([level, count]) => {
                    html += `
                        <div class="stat-card">
                            <h3>${level} Level</h3>
                            <div class="value">${count}</div>
                            <div class="label">${level.toLowerCase()} entries</div>
                        </div>
                    `;
                });
            }

            statsGrid.innerHTML = html;
        }

        function toggleLogContent(index) {
            const content = document.getElementById(`logContent${index}`);
            content.classList.toggle('show');
        }

        // Export logs functionality
        async function exportLogs() {
            const date = document.getElementById('logDate').value;
            const type = document.getElementById('logType').value;

            const params = new URLSearchParams({
                action: 'export_logs',
                date: date,
                type: type
            });

            window.open('log_api.php?' + params, '_blank');
        }
    </script>
</body>

</html>