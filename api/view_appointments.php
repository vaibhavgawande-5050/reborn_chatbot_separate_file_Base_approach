<?php
// Simple appointment viewer for maintenance
header('Content-Type: text/html; charset=UTF-8');

echo "<h2>📅 Appointment Management</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
    .appointment { background: white; padding: 15px; margin: 10px 0; border-radius: 8px; border-left: 4px solid #27ae60; }
    .date-folder { background: #e8f5e9; padding: 10px; margin: 15px 0; border-radius: 5px; }
    .stats { background: #fff3cd; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
    .pending { border-left-color: #f39c12; }
    .confirmed { border-left-color: #27ae60; }
    .cancelled { border-left-color: #e74c3c; }
</style>";

$appointmentsDir = 'chatbot_data/appointments';
$totalAppointments = 0;
$todayAppointments = 0;
$upcomingAppointments = 0;

if (!is_dir($appointmentsDir)) {
    echo "<p>❌ Appointments directory not found!</p>";
    exit;
}

// Get all date folders
$dateFolders = [];
$items = scandir($appointmentsDir);
foreach ($items as $item) {
    if ($item !== '.' && $item !== '..' && is_dir($appointmentsDir . '/' . $item) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $item)) {
        $dateFolders[] = $item;
    }
}

// Sort date folders
sort($dateFolders);

$today = date('Y-m-d');

// Count appointments
foreach ($dateFolders as $dateFolder) {
    $folderPath = $appointmentsDir . '/' . $dateFolder;
    $files = glob($folderPath . '/appointment_*.json');
    $count = count($files);
    $totalAppointments += $count;

    if ($dateFolder === $today) {
        $todayAppointments = $count;
    } elseif ($dateFolder > $today) {
        $upcomingAppointments += $count;
    }
}

// Display statistics
echo "<div class='stats'>";
echo "<h3>📊 Appointment Statistics</h3>";
echo "<p><strong>Total Appointments:</strong> $totalAppointments</p>";
echo "<p><strong>Today's Appointments:</strong> $todayAppointments</p>";
echo "<p><strong>Upcoming Appointments:</strong> $upcomingAppointments</p>";
echo "<p><strong>Last Updated:</strong> " . date('Y-m-d H:i:s') . "</p>";
echo "</div>";

if (empty($dateFolders)) {
    echo "<p>📝 No appointments found yet.</p>";
    exit;
}

// Display appointments by date
foreach (array_reverse($dateFolders) as $dateFolder) {
    $folderPath = $appointmentsDir . '/' . $dateFolder;
    $files = glob($folderPath . '/appointment_*.json');

    if (empty($files)) continue;

    echo "<div class='date-folder'>";
    echo "<h3>📅 " . date('l, F j, Y', strtotime($dateFolder)) . " ($dateFolder)</h3>";
    echo "<p>Appointments: " . count($files) . "</p>";
    echo "</div>";

    foreach ($files as $file) {
        $data = json_decode(file_get_contents($file), true);
        if (!$data) continue;

        $statusClass = $data['status'] ?? 'pending';
        $statusEmoji = [
            'pending' => '⏳',
            'confirmed' => '✅',
            'cancelled' => '❌'
        ][$statusClass] ?? '⏳';

        echo "<div class='appointment $statusClass'>";
        echo "<h4>$statusEmoji " . htmlspecialchars($data['full_name']) . "</h4>";
        echo "<p><strong>📱 Mobile:</strong> " . htmlspecialchars($data['mobile']) . "</p>";
        echo "<p><strong>📧 Email:</strong> " . htmlspecialchars($data['email']) . "</p>";
        echo "<p><strong>📅 Date:</strong> " . htmlspecialchars($data['appointment_date']) . "</p>";
        echo "<p><strong>🆔 ID:</strong> " . htmlspecialchars($data['id']) . "</p>";
        echo "<p><strong>⏰ Booked:</strong> " . htmlspecialchars($data['created_at']) . "</p>";
        echo "<p><strong>📊 Status:</strong> " . ucfirst($statusClass) . "</p>";
        echo "<p><strong>🌐 IP:</strong> " . htmlspecialchars($data['ip_address'] ?? 'unknown') . "</p>";
        echo "</div>";
    }
}

// Show recent appointment log if exists
$logFile = $appointmentsDir . '/appointment_log.json';
if (file_exists($logFile)) {
    $logs = json_decode(file_get_contents($logFile), true);
    if ($logs && is_array($logs)) {
        echo "<div class='date-folder'>";
        echo "<h3>📋 Recent Activity (Last 10 entries)</h3>";
        echo "</div>";

        $recentLogs = array_slice(array_reverse($logs), 0, 10);
        foreach ($recentLogs as $log) {
            echo "<div class='appointment'>";
            echo "<p><strong>⏰ " . htmlspecialchars($log['timestamp']) . "</strong></p>";
            echo "<p>" . htmlspecialchars($log['message']) . "</p>";
            if (!empty($log['data'])) {
                echo "<p><small>📊 " . htmlspecialchars(json_encode($log['data'])) . "</small></p>";
            }
            echo "</div>";
        }
    }
}

echo "<hr><p><small>🔄 Refresh this page to see latest appointments</small></p>";
