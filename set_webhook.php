<?php
require __DIR__ . '/vendor/autoload.php';

use Longman\TelegramBot\Telegram;

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$config = $mysqli->query("SELECT * FROM bot_config ORDER BY id DESC LIMIT 1")->fetch_assoc();

if (empty($config['bot_token'])) {
    die('Bot nicht konfiguriert!');
}

try {
    $telegram = new Telegram($config['bot_token'], $config['bot_username']);
    
    // Webhook URL - ERSETZE MIT DEINER IP/DOMAIN
    $webhook_url = 'http://192.168.0.121/webhook.php';
    
    $result = $telegram->setWebhook($webhook_url);
    
    if ($result->isOk()) {
        echo "✅ Webhook erfolgreich gesetzt!\n";
        echo "URL: " . $webhook_url . "\n";
    } else {
        echo "❌ Fehler: " . $result->getDescription();
    }
    
} catch (Exception $e) {
    echo "❌ Fehler: " . $e->getMessage();
}
?>
