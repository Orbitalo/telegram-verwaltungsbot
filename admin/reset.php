<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$success = '';
$error = '';

// Vollständiger Reset
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['full_reset'])) {
    $confirm = $_POST['confirm_text'] ?? '';
    
    if ($confirm === 'RESET') {
        // Webhook löschen (falls Bot konfiguriert)
        $config = $mysqli->query("SELECT * FROM bot_config ORDER BY id DESC LIMIT 1")->fetch_assoc();
        if ($config && !empty($config['bot_token'])) {
            require_once '../vendor/autoload.php';
            try {
                $telegram = new Longman\TelegramBot\Telegram($config['bot_token'], $config['bot_username']);
                $telegram->deleteWebhook();
            } catch (Exception $e) {
                // Ignorieren
            }
        }
        
        // Alle Daten löschen
        $mysqli->query("TRUNCATE TABLE bot_config");
        $mysqli->query("TRUNCATE TABLE users");
        $mysqli->query("TRUNCATE TABLE messages");
        $mysqli->query("TRUNCATE TABLE keyboards");
        $mysqli->query("TRUNCATE TABLE callback_responses");
        $mysqli->query("TRUNCATE TABLE webhook_config");
        
        $success = '✅ System erfolgreich zurückgesetzt! Alle Daten wurden gelöscht.';
    } else {
        $error = 'Bestätigung fehlgeschlagen! Bitte "RESET" eingeben.';
    }
}

// Nur Bot-Konfiguration löschen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_bot'])) {
    $mysqli->query("TRUNCATE TABLE bot_config");
    $mysqli->query("TRUNCATE TABLE webhook_config");
    $success = '✅ Bot-Konfiguration gelöscht!';
}

// Nur Benutzer löschen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_users'])) {
    $mysqli->query("TRUNCATE TABLE users");
    $mysqli->query("TRUNCATE TABLE messages");
    $success = '✅ Alle Benutzer und Nachrichten gelöscht!';
}

// Nur Keyboards löschen
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_keyboards'])) {
    $mysqli->query("TRUNCATE TABLE keyboards");
    $mysqli->query("TRUNCATE TABLE callback_responses");
    $success = '✅ Alle Keyboards und Callback-Antworten gelöscht!';
}

// Statistiken
$bot_config_count = $mysqli->query("SELECT COUNT(*) as count FROM bot_config")->fetch_assoc()['count'];
$users_count = $mysqli->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$messages_count = $mysqli->query("SELECT COUNT(*) as count FROM messages")->fetch_assoc()['count'];
$keyboards_count = $mysqli->query("SELECT COUNT(*) as count FROM keyboards")->fetch_assoc()['count'];
$callbacks_count = $mysqli->query("SELECT COUNT(*) as count FROM callback_responses")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Reset</title>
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
            margin-bottom: 20px;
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
        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        input:focus {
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
        .danger-btn {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        }
        .warning-btn {
            background: linear-gradient(135deg, #ffc107 0%, #e0a800 100%);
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
        .warning-box {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin-bottom: 20px;
        }
        .danger-box {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            padding: 15px;
            margin-bottom: 20px;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        .stat-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            text-align: center;
        }
        .stat-item h3 {
            font-size: 32px;
            color: #667eea;
            margin-bottom: 5px;
        }
        .stat-item p {
            color: #666;
            font-size: 14px;
        }
        .reset-section {
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .reset-section h3 {
            margin-bottom: 15px;
            color: #333;
        }
        .two-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 768px) {
            .two-columns {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script>
        function confirmFullReset() {
            return confirm('⚠️ ACHTUNG!\n\nDies wird ALLE Daten unwiderruflich löschen:\n- Bot-Konfiguration\n- Alle Benutzer\n- Alle Nachrichten\n- Alle Keyboards\n- Alle Callback-Antworten\n\nBist du dir absolut sicher?');
        }
        
        function confirmPartialReset(type) {
            const messages = {
                'bot': 'Bot-Konfiguration und Webhook',
                'users': 'Alle Benutzer und Nachrichten',
                'keyboards': 'Alle Keyboards und Callback-Antworten'
            };
            return confirm('Wirklich ' + messages[type] + ' löschen?');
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
            <a href="artikel.php">📦 Artikel</a>
            <a href="texte.php">📝 Texte</a>
            <a href="keyboards.php">⌨️ Keyboards</a>
            <a href="broadcast.php">📢 Broadcast</a>
            <a href="reset.php" class="active">🔄 Reset</a>
        </div>
        
        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">📊 Aktuelle Daten im System</h2>
            
            <div class="stats-grid">
                <div class="stat-item">
                    <h3><?= $bot_config_count ?></h3>
                    <p>Bot-Konfiguration</p>
                </div>
                <div class="stat-item">
                    <h3><?= $users_count ?></h3>
                    <p>Benutzer</p>
                </div>
                <div class="stat-item">
                    <h3><?= $messages_count ?></h3>
                    <p>Nachrichten</p>
                </div>
                <div class="stat-item">
                    <h3><?= $keyboards_count ?></h3>
                    <p>Keyboards</p>
                </div>
                <div class="stat-item">
                    <h3><?= $callbacks_count ?></h3>
                    <p>Callback-Antworten</p>
                </div>
            </div>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">⚙️ Teilweise zurücksetzen</h2>
            
            <div class="warning-box">
                <strong>⚠️ Hinweis:</strong> Diese Aktionen löschen nur bestimmte Daten. Der Rest bleibt erhalten.
            </div>
            
            <div class="two-columns">
                <div class="reset-section">
                    <h3>🤖 Bot-Konfiguration</h3>
                    <p style="margin-bottom: 15px; color: #666;">Löscht Bot-Token, Username und Webhook-Einstellungen.</p>
                    <form method="POST" onsubmit="return confirmPartialReset('bot')">
                        <button type="submit" name="reset_bot" class="warning-btn">🗑️ Bot-Config löschen</button>
                    </form>
                </div>
                
                <div class="reset-section">
                    <h3>👥 Benutzer & Nachrichten</h3>
                    <p style="margin-bottom: 15px; color: #666;">Löscht alle registrierten Benutzer und gesendeten Nachrichten.</p>
                    <form method="POST" onsubmit="return confirmPartialReset('users')">
                        <button type="submit" name="reset_users" class="warning-btn">🗑️ Benutzer löschen</button>
                    </form>
                </div>
            </div>
            
            <div class="reset-section" style="margin-top: 20px;">
                <h3>⌨️ Keyboards & Callbacks</h3>
                <p style="margin-bottom: 15px; color: #666;">Löscht alle erstellten Keyboards und Callback-Antworten.</p>
                <form method="POST" onsubmit="return confirmPartialReset('keyboards')">
                    <button type="submit" name="reset_keyboards" class="warning-btn">🗑️ Keyboards löschen</button>
                </form>
            </div>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">🔴 Vollständiger System-Reset</h2>
            
            <div class="danger-box">
                <strong>⚠️ WARNUNG!</strong><br>
                Dies löscht ALLE Daten unwiderruflich:<br>
                • Bot-Konfiguration (Token, Username)<br>
                • Alle registrierten Benutzer<br>
                • Alle gesendeten Nachrichten<br>
                • Alle erstellten Keyboards<br>
                • Alle Callback-Antworten<br>
                • Webhook-Einstellungen<br><br>
                <strong>Das System wird auf Werkseinstellungen zurückgesetzt!</strong><br>
                Nur der Admin-Account (admin/astral66) bleibt erhalten.
            </div>
            
            <form method="POST" onsubmit="return confirmFullReset()">
                <div class="form-group">
                    <label>Bestätigung: Gib "RESET" ein (Großbuchstaben) *</label>
                    <input type="text" name="confirm_text" placeholder="RESET" required>
                </div>
                
                <button type="submit" name="full_reset" class="danger-btn">🔴 ALLES LÖSCHEN</button>
            </form>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">📦 Container klonen</h2>
            
            <div class="warning-box">
                <strong>💡 Tipp zum Klonen:</strong><br><br>
                
                <strong>Vor dem Klonen:</strong><br>
                1. Führe einen vollständigen Reset durch<br>
                2. Stoppe den Container: <code>pct stop [CONTAINER-ID]</code><br>
                3. Klone den Container in Proxmox<br>
                4. Starte den geklonten Container<br><br>
                
                <strong>Nach dem Klonen:</strong><br>
                Der geklonte Container ist sofort einsatzbereit!<br>
                Du musst nur noch:<br>
                • Neuen Bot-Token eintragen<br>
                • Webhook setzen<br>
                • Fertig! 🎉
            </div>
        </div>
    </div>
</body>
</html>
