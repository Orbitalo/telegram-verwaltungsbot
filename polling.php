<?php
require __DIR__ . '/vendor/autoload.php';
use Longman\TelegramBot\Telegram;
use Longman\TelegramBot\Request;

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$mysqli->set_charset('utf8mb4');

$config = $mysqli->query("SELECT * FROM bot_config ORDER BY id DESC LIMIT 1")->fetch_assoc();
if (empty($config['bot_token'])) die("❌ Token fehlt\n");

try {
    $telegram = new Telegram($config['bot_token'], $config['bot_username']);
    $telegram->deleteWebhook();
    
    echo "✅ Bot läuft\n🤖 @" . $config['bot_username'] . "\n" . str_repeat("=", 50) . "\n\n";
    $last_update_id = 0;
    
    while (true) {
        $response = Request::getUpdates(['offset' => $last_update_id + 1, 'timeout' => 30]);
        if (!$response->isOk()) { sleep(3); continue; }
        
        foreach ($response->getResult() as $update) {
            $last_update_id = $update->getUpdateId();
            
            if ($message = $update->getMessage()) {
                $chat_id = $message->getChat()->getId();
                $text = $message->getText() ?? '';
                $from = $message->getFrom();
                $user_id = $from->getId();
                $username = $from->getUsername();
                $first_name = $from->getFirstName();
                $last_name = $from->getLastName();
                
                // User speichern
                $stmt = $mysqli->prepare("INSERT INTO users (id, username, first_name, last_name) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE username=?, first_name=?, last_name=?, last_interaction=NOW()");
                if ($stmt) {
                    $stmt->bind_param("issssss", $user_id, $username, $first_name, $last_name, $username, $first_name, $last_name);
                    $stmt->execute();
                }
                
                // Nachricht speichern (MIT TEXT!)
                $stmt_msg = $mysqli->prepare("INSERT INTO messages (chat_id, message_text, message_type) VALUES (?, ?, 'incoming')");
                if ($stmt_msg) {
                    $stmt_msg->bind_param("is", $chat_id, $text);
                    $stmt_msg->execute();
                }
                
                echo "[" . date('H:i:s') . "] 📨 $first_name ($chat_id): $text\n";
                
                // /start
                if ($text === '/start') {
                    $artikel_result = $mysqli->query("SELECT * FROM artikel WHERE aktiv = 1 ORDER BY reihenfolge ASC, id ASC");
                    
                    if ($artikel_result && $artikel_result->num_rows > 0) {
                        $keyboard = [];
                        while ($artikel = $artikel_result->fetch_assoc()) {
                            $keyboard[] = [['text' => $artikel['button_text'], 'callback_data' => $artikel['callback_data']]];
                        }
                        
                        Request::sendMessage([
                            'chat_id' => $chat_id,
                            'text' => "👋 Willkommen, $first_name!\n\n🛍️ Unser Shop:\n\nWähle einen Artikel aus:",
                            'parse_mode' => 'Markdown',
                            'reply_markup' => ['inline_keyboard' => $keyboard]
                        ]);
                        echo "[" . date('H:i:s') . "] 📤 Shop-Menü gesendet\n";
                    } else {
                        Request::sendMessage([
                            'chat_id' => $chat_id,
                            'text' => "👋 Willkommen!\n\n❌ Aktuell sind keine Artikel verfügbar.",
                        ]);
                    }
                }
                
                // /id
                elseif ($text === '/id' || $text === '/chatid') {
                    Request::sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "🆔 *Deine Chat-ID:*\n\n`$chat_id`",
                        'parse_mode' => 'Markdown',
                    ]);
                }
            }
            
            // Button-Klicks
            if ($callback = $update->getCallbackQuery()) {
                $chat_id = $callback->getFrom()->getId();
                $callback_data = $callback->getData();
                $first_name = $callback->getFrom()->getFirstName();
                
                echo "[" . date('H:i:s') . "] 🔘 Button: $callback_data\n";
                
                // Zurück
                if ($callback_data === 'zurueck') {
                    $artikel_result = $mysqli->query("SELECT * FROM artikel WHERE aktiv = 1 ORDER BY reihenfolge ASC");
                    $keyboard = [];
                    while ($artikel = $artikel_result->fetch_assoc()) {
                        $keyboard[] = [['text' => $artikel['button_text'], 'callback_data' => $artikel['callback_data']]];
                    }
                    
                    Request::sendMessage([
                        'chat_id' => $chat_id,
                        'text' => "⬅️ Zurück zur Artikelauswahl:",
                        'reply_markup' => ['inline_keyboard' => $keyboard]
                    ]);
                }
                // Artikel
                else {
                    $base_callback = preg_replace('/(_(kaufen|info|kontakt))$/', '', $callback_data);
                    $stmt = $mysqli->prepare("SELECT * FROM artikel WHERE callback_data = ? AND aktiv = 1");
                    $stmt->bind_param("s", $base_callback);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($artikel = $result->fetch_assoc()) {
                        // Artikel anzeigen
                        if ($callback_data === $base_callback) {
                            $text = "📦 *{$artikel['name']}*\n\n";
                            $text .= "💰 Preis: *" . number_format($artikel['preis'], 2, ',', '.') . "€*\n";
                            if ($artikel['lieferzeit']) $text .= "📦 Lieferzeit: {$artikel['lieferzeit']}\n";
                            if ($artikel['bewertung']) $text .= "⭐ Bewertung: {$artikel['bewertung']}\n";
                            if ($artikel['beschreibung']) $text .= "\n{$artikel['beschreibung']}\n";
                            if ($artikel['features']) $text .= "\n✨ *Features:*\n{$artikel['features']}\n";
                            $text .= "\nWas möchtest du tun?";
                            
                            $keyboard = [
                                'inline_keyboard' => [
                                    [['text' => '🛒 Jetzt kaufen', 'callback_data' => $artikel['callback_data'] . '_kaufen']],
                                    [['text' => 'ℹ️ Mehr Infos', 'callback_data' => $artikel['callback_data'] . '_info']],
                                    [['text' => '📞 Kontakt', 'callback_data' => $artikel['callback_data'] . '_kontakt']],
                                ]
                            ];
                            
                            if (!empty($artikel['bild_url'])) {
                                $keyboard['inline_keyboard'][] = [['text' => '📸 Bilder', 'url' => $artikel['bild_url']]];
                            }
                            
                            $keyboard['inline_keyboard'][] = [['text' => '⬅️ Zurück', 'callback_data' => 'zurueck']];
                            
                            Request::sendMessage([
                                'chat_id' => $chat_id,
                                'text' => $text,
                                'parse_mode' => 'Markdown',
                                'reply_markup' => $keyboard
                            ]);
                        }
                        // Kaufen
                        elseif (str_ends_with($callback_data, '_kaufen')) {
                            $notif = "🛒 *KAUFANFRAGE*\n\n📦 {$artikel['name']}\n👤 $first_name\n🆔 $chat_id\n💰 " . number_format($artikel['preis'], 2, ',', '.') . "€\n⏰ " . date('d.m.Y H:i:s');
                            $stmt_notif = $mysqli->prepare("INSERT INTO messages (chat_id, message_text, message_type) VALUES (?, ?, 'notification')");
                            $stmt_notif->bind_param("is", $chat_id, $notif);
                            $stmt_notif->execute();
                            
                            Request::sendMessage([
                                'chat_id' => $chat_id,
                                'text' => "✅ *Kaufanfrage registriert!*\n\n📦 {$artikel['name']}\n💰 " . number_format($artikel['preis'], 2, ',', '.') . "€\n\n✉️ Wir melden uns innerhalb von 24h!\n\n_Referenz: $chat_id_",
                                'parse_mode' => 'Markdown',
                            ]);
                            
                            echo "[" . date('H:i:s') . "] 🔔 KAUFANFRAGE\n";
                        }
                        // Info
                        elseif (str_ends_with($callback_data, '_info')) {
                            $text = "ℹ️ *{$artikel['name']} - Details*\n\n";
                            if ($artikel['features']) $text .= "{$artikel['features']}\n\n";
                            if ($artikel['beschreibung']) $text .= "{$artikel['beschreibung']}";
                            
                            Request::sendMessage([
                                'chat_id' => $chat_id,
                                'text' => $text,
                                'parse_mode' => 'Markdown',
                            ]);
                        }
                        // Kontakt
                        elseif (str_ends_with($callback_data, '_kontakt')) {
                            $notif = "📞 *KONTAKT*\n\n📦 {$artikel['name']}\n👤 $first_name\n🆔 $chat_id\n⏰ " . date('d.m.Y H:i:s');
                            $stmt_notif = $mysqli->prepare("INSERT INTO messages (chat_id, message_text, message_type) VALUES (?, ?, 'notification')");
                            $stmt_notif->bind_param("is", $chat_id, $notif);
                            $stmt_notif->execute();
                            
                            Request::sendMessage([
                                'chat_id' => $chat_id,
                                'text' => "📞 *Kontaktanfrage registriert!*\n\nWir melden uns innerhalb von 24h.\n\n_Referenz: $chat_id_",
                                'parse_mode' => 'Markdown',
                            ]);
                            
                            echo "[" . date('H:i:s') . "] 🔔 KONTAKT\n";
                        }
                    }
                }
                
                Request::answerCallbackQuery(['callback_query_id' => $callback->getId()]);
            }
        }
        usleep(500000);
    }
} catch (Exception $e) {
    echo "❌ " . $e->getMessage() . "\n";
}
?>
