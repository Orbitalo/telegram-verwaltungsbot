<?php
require __DIR__ . '/vendor/autoload.php';

use Longman\TelegramBot\Telegram;
use Longman\TelegramBot\Request;

$bot_token = '8211169293:AAF7ph97k5IQI2AC2CKY4LdZOyW-oZGoKts';

$bot_username = 'CambodiaRentalBot';

echo "Token: $bot_token\n";
echo "Token-Länge: " . strlen($bot_token) . "\n";
echo "Username: $bot_username\n\n";

try {
    $telegram = new Telegram($bot_token, $bot_username);
    
    $result = Request::getMe();
    
    if ($result->isOk()) {
        echo "✅ Bot Token ist gültig!\n\n";
        $bot_info = $result->getResult();
        echo "Bot ID: " . $bot_info->getId() . "\n";
        echo "Bot Name: " . $bot_info->getFirstName() . "\n";
        echo "Bot Username: @" . $bot_info->getUsername() . "\n";
    } else {
        echo "❌ Token ungültig: " . $result->getDescription() . "\n";
    }
    
    echo "\n--- Webhook Info ---\n";
    $webhook_result = Request::getWebhookInfo();
    
    if ($webhook_result->isOk()) {
        $info = $webhook_result->getResult();
        echo "Webhook URL: " . ($info->getUrl() ?: 'NICHT GESETZT') . "\n";
        echo "Pending Updates: " . $info->getPendingUpdateCount() . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Exception: " . $e->getMessage() . "\n";
}
