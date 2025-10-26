<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$success = '';
$error = '';

// Bot Config laden
$config = $mysqli->query("SELECT * FROM bot_config ORDER BY id DESC LIMIT 1")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bot_token = trim($_POST['bot_token'] ?? '');
    $bot_username = trim($_POST['bot_username'] ?? '');
    $webhook_url = trim($_POST['webhook_url'] ?? '');
    
    if (empty($bot_token) || empty($bot_username)) {
        $error = 'Bot Token und Username sind erforderlich!';
    } else {
        if ($config) {
            $stmt = $mysqli->prepare("UPDATE bot_config SET bot_token = ?, bot_username = ?, webhook_url = ? WHERE id = ?");
            $stmt->bind_param("sssi", $bot_token, $bot_username, $webhook_url, $config['id']);
        } else {
            $stmt = $mysqli->prepare("INSERT INTO bot_config (bot_token, bot_username, webhook_url) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $bot_token, $bot_username, $webhook_url);
        }
        
        if ($stmt->execute()) {
            $success = 'Bot-Konfiguration erfolgreich gespeichert!';
            $config = $mysqli->query("SELECT * FROM bot_config ORDER BY id DESC LIMIT 1")->fetch_assoc();
        } else {
            $error = 'Fehler beim Speichern der Konfiguration!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bot-Konfiguration</title>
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
        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        input[type="text"]:focus {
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
        }
        .info-box h3 {
            margin-bottom: 10px;
            color: #2196F3;
        }
        .info-box p {
            margin-bottom: 5px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🤖 Telegram Bot Dashboard</h1>
        <a href="logout.php" class="logout">Abmelden</a>
    </div>
    
    <div class="container">
        <div class="nav">
            <a href="dashboard.php">📊 Dashboard</a>
            <a href="bot-config.php" class="active">⚙️ Bot-Konfiguration</a>
            <a href="users.php">👥 Benutzer</a>
            <a href="messages.php">💬 Nachrichten</a>
            <a href="artikel.php">📦 Artikel</a>
            <a href="texte.php">📝 Texte</a>
            <a href="keyboards.php">⌨️ Keyboards</a>
            <a href="broadcast.php">📢 Broadcast</a>
            <a href="reset.php">🔄 Reset</a>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">⚙️ Bot-Konfiguration</h2>
            
            <?php if ($success): ?>
                <div class="success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="info-box">
                <h3>ℹ️ So erstellst du einen Bot:</h3>
                <p>1. Öffne Telegram und suche nach <strong>@BotFather</strong></p>
                <p>2. Sende den Befehl <strong>/newbot</strong></p>
                <p>3. Folge den Anweisungen und wähle einen Namen und Username</p>
                <p>4. Kopiere das Bot-Token und füge es unten ein</p>
                <p>5. Der Bot-Username ist der Name mit @ (z.B. @MeinBot)</p>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Bot Token *</label>
                    <input type="text" name="bot_token" value="<?= htmlspecialchars($config['bot_token'] ?? '') ?>" placeholder="1234567890:ABCdefGHIjklMNOpqrsTUVwxyz" required>
                </div>
                
                <div class="form-group">
                    <label>Bot Username *</label>
                    <input type="text" name="bot_username" value="<?= htmlspecialchars($config['bot_username'] ?? '') ?>" placeholder="@MeinBot" required>
                </div>
                
                <div class="form-group">
                    <label>Webhook URL (optional)</label>
                    <input type="text" name="webhook_url" value="<?= htmlspecialchars($config['webhook_url'] ?? '') ?>" placeholder="http://192.168.0.121/webhook.php">
                </div>
                
                <button type="submit">💾 Speichern</button>
            </form>
        </div>
    </div>
</body>
</html>
