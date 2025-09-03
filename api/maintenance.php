<?php

/**
 * Maintenance Script for Daily Folder Structure
 * Helps manage logs, conversations, and leads with the new daily folder organization
 */

require_once 'chatbot_data/conversation_storage.php';
require_once 'chatbot_data/lead_storage.php';

class MaintenanceManager
{
    private $conversationStorage;
    private $leadStorage;

    public function __construct()
    {
        $this->conversationStorage = new ConversationStorage();
        $this->leadStorage = new LeadStorage();
    }

    /**
     * Display system status with daily folder structure
     */
    public function displayStatus()
    {
        echo "=== REBORN CHATBOT MAINTENANCE STATUS ===\n\n";

        // Conversation stats
        $conversationDates = $this->conversationStorage->getAvailableDates();
        echo "📁 Conversation Data:\n";
        echo "   - Available dates: " . count($conversationDates) . "\n";
        echo "   - Date range: " . (empty($conversationDates) ? 'None' : min($conversationDates) . ' to ' . max($conversationDates)) . "\n";

        // Lead stats
        $leadDates = $this->leadStorage->getAvailableDates();
        echo "\n👥 Lead Data:\n";
        echo "   - Available dates: " . count($leadDates) . "\n";
        echo "   - Date range: " . (empty($leadDates) ? 'None' : min($leadDates) . ' to ' . max($leadDates)) . "\n";

        // Log stats
        $logFiles = $this->conversationStorage->getLogFiles();
        $totalLogSize = $this->conversationStorage->getTotalLogSize();
        echo "\n📊 Log Files:\n";
        echo "   - Total log files: " . count($logFiles) . "\n";
        echo "   - Total log size: " . $this->formatBytes($totalLogSize) . "\n";

        // Recent activity
        echo "\n🕒 Recent Activity (Last 7 days):\n";
        for ($i = 0; $i < 7; $i++) {
            $date = date('Y-m-d', strtotime("-$i days"));
            $conversations = $this->conversationStorage->getConversationsForDate($date);
            $leads = $this->leadStorage->getLeadsForDate($date);

            if (!empty($conversations) || !empty($leads)) {
                echo "   - $date: " . count($conversations) . " conversations, " . count($leads) . " leads\n";
            }
        }
    }

    /**
     * Clean up old data
     */
    public function cleanup($daysToKeep = 30)
    {
        echo "\n=== CLEANUP OPERATION ===\n";
        echo "Keeping data for last $daysToKeep days...\n\n";

        // Clean conversations
        $deletedConversations = $this->conversationStorage->cleanupOldConversations($daysToKeep);
        echo "🗑️  Deleted $deletedConversations old conversation folders\n";

        // Clean logs
        $deletedLogs = $this->conversationStorage->cleanupOldLogs($daysToKeep);
        echo "🗑️  Deleted $deletedLogs old log folders\n";

        echo "\n✅ Cleanup completed!\n";
    }

    /**
     * Generate daily report
     */
    public function generateDailyReport($date = null)
    {
        if (!$date) {
            $date = date('Y-m-d');
        }

        echo "\n=== DAILY REPORT FOR $date ===\n";

        // Conversations
        $conversations = $this->conversationStorage->getConversationsForDate($date);
        echo "\n💬 Conversations: " . count($conversations) . "\n";

        if (!empty($conversations)) {
            $totalMessages = 0;
            $verifiedSessions = 0;

            foreach ($conversations as $conversation) {
                $totalMessages += count($conversation['conversation'] ?? []);
                if ($conversation['verified'] ?? false) {
                    $verifiedSessions++;
                }
            }

            echo "   - Total messages: $totalMessages\n";
            echo "   - Verified sessions: $verifiedSessions\n";
            echo "   - Verification rate: " . round(($verifiedSessions / count($conversations)) * 100, 1) . "%\n";
        }

        // Leads
        $leads = $this->leadStorage->getLeadsForDate($date);
        echo "\n👥 Leads: " . count($leads) . "\n";

        if (!empty($leads)) {
            $deviceBreakdown = [];
            foreach ($leads as $lead) {
                $device = $lead['device_info'] ?? 'Unknown';
                $deviceBreakdown[$device] = ($deviceBreakdown[$device] ?? 0) + 1;
            }

            echo "   - Device breakdown:\n";
            foreach ($deviceBreakdown as $device => $count) {
                echo "     * $device: $count\n";
            }
        }

        // Log files
        $logFiles = $this->conversationStorage->getLogFiles();
        $todayLogs = array_filter($logFiles, function ($log) use ($date) {
            return $log['date'] === $date;
        });

        echo "\n📊 Log Files: " . count($todayLogs) . "\n";
        foreach ($todayLogs as $log) {
            echo "   - {$log['type']}: " . $this->formatBytes($log['size']) . "\n";
        }
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2)
    {
        $units = array('B', 'KB', 'MB', 'GB', 'TB');

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }
}

// CLI usage
if (php_sapi_name() === 'cli') {
    $maintenance = new MaintenanceManager();

    if (isset($argv[1])) {
        switch ($argv[1]) {
            case 'status':
                $maintenance->displayStatus();
                break;
            case 'cleanup':
                $days = isset($argv[2]) ? (int)$argv[2] : 30;
                $maintenance->cleanup($days);
                break;
            case 'report':
                $date = isset($argv[2]) ? $argv[2] : null;
                $maintenance->generateDailyReport($date);
                break;
            default:
                echo "Usage: php maintenance.php [status|cleanup|report] [options]\n";
                echo "  status                    - Show system status\n";
                echo "  cleanup [days]           - Clean up old data (default: 30 days)\n";
                echo "  report [YYYY-MM-DD]      - Generate daily report (default: today)\n";
        }
    } else {
        $maintenance->displayStatus();
    }
}
