<?php
require __DIR__ . '/vendor/autoload.php';

use Longman\TelegramBot\Telegram;
use Longman\TelegramBot\Request;

$bot_token = '8211169293:AAF7ph97k5IQI2AC2CKY4LdZOyW-oZGoKts';
$bot_username = 'CambodiaRentalBot';
$chat_id = 674951792;

try {
    $telegram = new Telegram($bot_token, $bot_username);
    
    $result = Request::sendMessage([
        'chat_id' => $chat_id,
        'text' => '🧪 Test-Nachricht direkt vom Script!',
    ]);
    
    if ($result->isOk()) {
        echo "✅ Nachricht erfolgreich gesendet!\n";
    } else {
        echo "❌ Fehler: " . $result->getDescription() . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Exception: " . $e->getMessage() . "\n";
}
?>
