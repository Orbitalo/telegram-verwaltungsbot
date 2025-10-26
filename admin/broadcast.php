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
$success = '';
$error = '';
$sent_count = 0;

// Bot Config laden
$config = $mysqli->query("SELECT * FROM bot_config ORDER BY id DESC LIMIT 1")->fetch_assoc();

// Nachricht senden
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    if (empty($config['bot_token'])) {
        $error = 'Bot nicht konfiguriert! Bitte zuerst Bot-Token eintragen.';
    } else {
        $message_text = trim($_POST['message_text'] ?? '');
        $send_to = $_POST['send_to'] ?? 'all';
        $specific_chat_id = trim($_POST['specific_chat_id'] ?? '');
        
        if (empty($message_text)) {
            $error = 'Nachrichtentext ist erforderlich!';
        } else {
            try {
                $telegram = new Telegram($config['bot_token'], $config['bot_username']);
                
                // Empfänger bestimmen
                $recipients = [];
                if ($send_to === 'all') {
                    $users = $mysqli->query("SELECT id FROM users");
                    while ($user = $users->fetch_assoc()) {
                        $recipients[] = $user['id'];
                    }
                } elseif ($send_to === 'specific' && !empty($specific_chat_id)) {
                    $recipients[] = intval($specific_chat_id);
                }
                
                // Nachrichten senden
                foreach ($recipients as $chat_id) {
                    $data = [
                        'chat_id' => $chat_id,
                        'text'    => $message_text,
                    ];
                    
                    $result = Request::sendMessage($data);
                    
                    if ($result->isOk()) {
                        $sent_count++;
                        
                        // In Datenbank speichern
                        $stmt = $mysqli->prepare("INSERT INTO messages (chat_id, message_text, message_type) VALUES (?, ?, 'broadcast')");
                        $stmt->bind_param("is", $chat_id, $message_text);
                        $stmt->execute();
                    } else {
                        $error .= "Fehler bei Chat-ID $chat_id: " . $result->getDescription() . "<br>";
                    }
                }
                
                if ($sent_count > 0) {
                    $success = "Nachricht erfolgreich an $sent_count Empfänger gesendet!";
                }
                
            } catch (Exception $e) {
                $error = 'Fehler beim Senden: ' . $e->getMessage();
            }
        }
    }
}

// Alle Benutzer für Auswahl laden
$users = $mysqli->query("SELECT * FROM users ORDER BY first_name ASC");
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Broadcast - Telegram Bot</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .header h1 {
            display: inline-block;
        }
        .logout {
            float: right;
            background: rgba(255,255,255,0.2);
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            color: white;
        }
        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
        }
        .nav {
            background: white;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .nav a {
            display: inline-block;
            padding: 10px 20px;
            margin-right: 10px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s;
        }
        .nav a:hover, .nav a.active {
            background: #764ba2;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        input[type="text"], textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        textarea {
            min-height: 150px;
            resize: vertical;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            padding: 12px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover {
            transform: translateY(-2px);
        }
        .success {
            background: #d4edda;
            color: #155724;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .radio-group {
            margin-bottom: 15px;
        }
        .radio-group label {
            display: inline-block;
            margin-right: 20px;
            font-weight: normal;
        }
        .radio-group input[type="radio"] {
            margin-right: 5px;
            width: auto;
        }
        #specific_chat_id_group {
            display: none;
        }
    </style>
    <script>
        function toggleChatIdInput() {
            const sendTo = document.querySelector('input[name="send_to"]:checked').value;
            const chatIdGroup = document.getElementById('specific_chat_id_group');
            
            if (sendTo === 'specific') {
                chatIdGroup.style.display = 'block';
            } else {
                chatIdGroup.style.display = 'none';
            }
        }
        
        window.onload = function() {
            const radios = document.querySelectorAll('input[name="send_to"]');
            radios.forEach(radio => {
                radio.addEventListener('change', toggleChatIdInput);
            });
        }
    </script>
</head>
<body>
    <div class="header">
        <h1>🤖 Telegram Bot Dashboard</h1>
        <a href="logout.php" class="logout">Abmelden</a>
    </div>
    
    <div class="container">
        <div class="nav">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="bot-config.php">⚙️ Bot-Konfiguration</a>
            <a href="users.php">👥 Benutzer</a>
            <a href="messages.php">💬 Nachrichten</a>
            <a href="messages.php">💬 Nachrichten</a>
            <a href="artikel.php">📦 Artikel</a>
            <a href="texte.php">📝 Texte</a>
            <a href="keyboards.php">⌨️ Keyboards</a>
            <a href="broadcast.php" class="active">📢 Broadcast</a>
            <a href="reset.php">🔄 Reset</a>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">📢 Nachricht senden</h2>
            
            <?php if ($success): ?>
                <div class="success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?= $error ?></div>
            <?php endif; ?>
            
            <?php if (empty($config['bot_token'])): ?>
                <div class="info-box">
                    ⚠️ Bot noch nicht konfiguriert! Bitte zuerst in der <a href="bot-config.php">Bot-Konfiguration</a> das Token eintragen.
                </div>
            <?php else: ?>
                <div class="info-box">
                    <strong>ℹ️ Hinweis:</strong> Du kannst Nachrichten an alle registrierten Benutzer oder an eine spezifische Chat-ID senden.
                </div>
                
                <form method="POST">
                    <div class="form-group">
                        <label>Empfänger auswählen</label>
                        <div class="radio-group">
                            <label>
                                <input type="radio" name="send_to" value="all" checked>
                                Alle Benutzer (<?= $users->num_rows ?> Empfänger)
                            </label>
                            <label>
                                <input type="radio" name="send_to" value="specific">
                                Spezifische Chat-ID
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group" id="specific_chat_id_group">
                        <label>Chat-ID</label>
                        <input type="text" name="specific_chat_id" placeholder="z.B. 674951792">
                    </div>
                    
                    <div class="form-group">
                        <label>Nachrichtentext *</label>
                        <textarea name="message_text" placeholder="Deine Nachricht..." required></textarea>
                    </div>
                    
                    <button type="submit" name="send_message">📤 Nachricht senden</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
