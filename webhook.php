<?php
require __DIR__ . '/vendor/autoload.php';

use Longman\TelegramBot\Telegram;
use Longman\TelegramBot\Request;

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');

// Bot Config laden
$config = $mysqli->query("SELECT * FROM bot_config ORDER BY id DESC LIMIT 1")->fetch_assoc();

if (empty($config['bot_token'])) {
    die('Bot nicht konfiguriert');
}

try {
    $telegram = new Telegram($config['bot_token'], $config['bot_username']);
    
    // MySQL aktivieren
    $telegram->enableMySql([
        'host'     => 'localhost',
        'user'     => 'telebot_user',
        'password' => 'astral66',
        'database' => 'telebot_db',
    ]);
    
    // Webhook-Daten empfangen
    $input = file_get_contents('php://input');
    $update = json_decode($input, true);
    
    // Callback Query verarbeiten (Button-Klick)
    if (isset($update['callback_query'])) {
        $callback_query = $update['callback_query'];
        $chat_id = $callback_query['from']['id'];
        $callback_data = $callback_query['data'];
        $message_id = $callback_query['message']['message_id'];
        
        // Spezielle Behandlung für show_chat_id
        if ($callback_data === 'show_chat_id') {
            $response_text = "🆔 Deine Chat-ID:\n\n<code>" . $chat_id . "</code>\n\nTippe auf die ID um sie zu kopieren.";
            
            $data = [
                'chat_id' => $chat_id,
                'text'    => $response_text,
                'parse_mode' => 'HTML',
            ];
            Request::sendMessage($data);
        } else {
            // Callback-Antwort aus Datenbank laden
            $stmt = $mysqli->prepare("SELECT response_text FROM callback_responses WHERE callback_data = ?");
            $stmt->bind_param("s", $callback_data);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $response_text = $row['response_text'];
                
                // Platzhalter ersetzen
                $response_text = str_replace('{CHAT_ID}', $chat_id, $response_text);
                $response_text = str_replace('{USER_ID}', $chat_id, $response_text);
            } else {
                $response_text = "Keine Antwort für diese Aktion konfiguriert.\n\nCallback-Daten: " . $callback_data;
            }
            
            // Antwort senden
            $data = [
                'chat_id' => $chat_id,
                'text'    => $response_text,
            ];
            Request::sendMessage($data);
        }
        
        // Callback Query beantworten (entfernt "Lädt..." Animation)
        Request::answerCallbackQuery([
            'callback_query_id' => $callback_query['id'],
        ]);
    }
    
    // Normale Nachrichten verarbeiten
    if (isset($update['message'])) {
        $message = $update['message'];
        $chat_id = $message['chat']['id'];
        $text = $message['text'] ?? '';
        
        // User in Datenbank speichern
        $user_id = $message['from']['id'];
        $username = $message['from']['username'] ?? null;
        $first_name = $message['from']['first_name'] ?? '';
        $last_name = $message['from']['last_name'] ?? '';
        
        $stmt = $mysqli->prepare("INSERT INTO users (id, username, first_name, last_name) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE username=?, first_name=?, last_name=?, last_interaction=NOW()");
        $stmt->bind_param("issssss", $user_id, $username, $first_name, $last_name, $username, $first_name, $last_name);
        $stmt->execute();
        
        // Auf /start reagieren
        if ($text === '/start') {
            $welcome_text = "👋 Willkommen, " . $first_name . "!\n\n";
            $welcome_text .= "🆔 Deine Chat-ID: <code>" . $chat_id . "</code>\n\n";
            $welcome_text .= "Du kannst diese ID kopieren und im Dashboard verwenden.\n\n";
            $welcome_text .= "Wähle eine Option:";
            
            $data = [
                'chat_id' => $chat_id,
                'text'    => $welcome_text,
                'parse_mode' => 'HTML',
                'reply_markup' => [
                    'inline_keyboard' => [
                        [
                            ['text' => '🆔 Chat-ID anzeigen', 'callback_data' => 'show_chat_id']
                        ]
                    ]
                ]
            ];
            Request::sendMessage($data);
        }
        
        // Auf /id oder /chatid reagieren
        if ($text === '/id' || $text === '/chatid') {
            $id_text = "🆔 Deine Chat-ID:\n\n";
            $id_text .= "<code>" . $chat_id . "</code>\n\n";
            $id_text .= "Tippe auf die ID um sie zu kopieren.";
            
            $data = [
                'chat_id' => $chat_id,
                'text'    => $id_text,
                'parse_mode' => 'HTML',
            ];
            Request::sendMessage($data);
        }
    }
    
} catch (Exception $e) {
    error_log('Telegram Bot Error: ' . $e->getMessage());
}
?>
