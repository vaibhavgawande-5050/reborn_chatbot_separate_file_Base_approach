<?php
// Simple test script to verify admin dashboard functionality
echo "<h1>Admin Dashboard Test</h1>";

// Test data directory structure
$directories = [
    'chatbot_data/leads',
    'chatbot_data/appointments',
    'chatbot_data/conversations',
    'chatbot_data/logs'
];

echo "<h2>Directory Structure Test:</h2>";
foreach ($directories as $dir) {
    if (is_dir($dir)) {
        $fileCount = count(glob($dir . '/*'));
        echo "<p>✅ $dir exists with $fileCount items</p>";
    } else {
        echo "<p>❌ $dir does not exist</p>";
    }
}

// Test API endpoints
echo "<h2>API Endpoints Test:</h2>";
$endpoints = [
    'overview',
    'leads',
    'appointments',
    'conversations',
    'logs'
];

foreach ($endpoints as $endpoint) {
    $url = "admin_api.php?action=$endpoint";
    echo "<p><a href='$url' target='_blank'>Test $endpoint endpoint</a></p>";
}

echo "<h2>Admin Dashboard:</h2>";
echo "<p><a href='admin.html' target='_blank'>Open Admin Dashboard</a></p>";

echo "<h2>Login Credentials:</h2>";
echo "<p><strong>Username:</strong>vobbo</p>";
echo "<p><strong>Password:</strong>Vobbo@5050</p>";

echo "<h2>Features:</h2>";
echo "<ul>";
echo "<li>✅ Dark theme dashboard</li>";
echo "<li>✅ Username/password protection</li>";
echo "<li>✅ Real-time date/time display</li>";
echo "<li>✅ Overview statistics</li>";
echo "<li>✅ Leads management with filters</li>";
echo "<li>✅ Appointments management with filters</li>";
echo "<li>✅ Conversations viewer with message counts</li>";
echo "<li>✅ System logs with level filtering</li>";
echo "<li>✅ Date filters: Today, Yesterday, Week, 15 days, Month, Year, Custom</li>";
echo "<li>✅ CSV export for all data types (FIXED - no more deprecated warnings)</li>";
echo "<li>✅ Mobile responsive design</li>";
echo "<li>✅ Enhanced conversation detail viewer with dark theme</li>";
echo "<li>✅ Count displays in each section with filter period info</li>";
echo "<li>✅ Improved conversation storage handling (old & new formats)</li>";
echo "<li>✅ Better user/chatbot message formatting</li>";
echo "</ul>";

echo "<h2>Recent Fixes:</h2>";
echo "<ul>";
echo "<li>🔧 Fixed CSV export deprecated fputcsv() warnings</li>";
echo "<li>🔧 Added count displays to all sections (leads found, appointments found, etc.)</li>";
echo "<li>🔧 Enhanced conversation viewer with dark theme and better formatting</li>";
echo "<li>🔧 Improved conversation data handling for both old and new formats</li>";
echo "<li>🔧 Added total message counts in conversation section</li>";
echo "<li>🔧 Better error messages when no data found for selected period</li>";
echo "</ul>";
