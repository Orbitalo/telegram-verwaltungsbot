<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

require '../vendor/autoload.php';

use Longman\TelegramBot\Telegram;
use Longman\TelegramBot\Request;

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');

echo "<h2>🔍 Broadcast Debug</h2>";

// Bot Config laden
$config = $mysqli->query("SELECT * FROM bot_config ORDER BY id DESC LIMIT 1")->fetch_assoc();

echo "<h3>1. Bot-Konfiguration:</h3>";
echo "<pre>";
print_r($config);
echo "</pre>";

if (empty($config['bot_token'])) {
    die("❌ FEHLER: Kein Bot-Token in der Datenbank!");
}

echo "<h3>2. Bot-Token vorhanden:</h3>";
echo "✅ Token: " . substr($config['bot_token'], 0, 10) . "...<br>";
echo "✅ Username: " . $config['bot_username'] . "<br>";

// Test-Nachricht senden
$test_chat_id = 674951792;
$test_message = "🧪 Debug-Test vom Dashboard um " . date('H:i:s');

echo "<h3>3. Sende Test-Nachricht an Chat-ID: $test_chat_id</h3>";

try {
    $telegram = new Telegram($config['bot_token'], $config['bot_username']);
    
    echo "✅ Telegram-Objekt erstellt<br>";
    
    $result = Request::sendMessage([
        'chat_id' => $test_chat_id,
        'text' => $test_message,
    ]);
    
    echo "<h3>4. Ergebnis:</h3>";
    
    if ($result->isOk()) {
        echo "✅ <strong style='color: green;'>ERFOLGREICH GESENDET!</strong><br>";
        echo "<pre>";
        print_r($result->getResult());
        echo "</pre>";
    } else {
        echo "❌ <strong style='color: red;'>FEHLER!</strong><br>";
        echo "Beschreibung: " . $result->getDescription() . "<br>";
        echo "<pre>";
        print_r($result);
        echo "</pre>";
    }
    
} catch (Exception $e) {
    echo "❌ <strong style='color: red;'>EXCEPTION!</strong><br>";
    echo "Fehler: " . $e->getMessage() . "<br>";
    echo "<pre>";
    print_r($e);
    echo "</pre>";
}

echo "<hr>";
echo "<a href='broadcast.php'>← Zurück zum Broadcast</a>";
?>
