<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$success = '';
$error = '';

// Text speichern
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_text'])) {
    $id = intval($_POST['text_id']);
    $text_inhalt = trim($_POST['text_inhalt'] ?? '');
    
    if (empty($text_inhalt)) {
        $error = '❌ Text darf nicht leer sein!';
    } else {
        $stmt = $mysqli->prepare("UPDATE bot_texte SET text_inhalt = ? WHERE id = ?");
        $stmt->bind_param("si", $text_inhalt, $id);
        
        if ($stmt->execute()) {
            shell_exec('sudo systemctl restart telegram-bot 2>&1');
            $success = '✅ Text gespeichert! Bot wurde neu gestartet.';
        } else {
            $error = '❌ Fehler beim Speichern: ' . $stmt->error;
        }
    }
}

// Texte laden
$texte_result = $mysqli->query("SELECT * FROM bot_texte ORDER BY kategorie ASC, text_label ASC");
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Texte verwalten - Telegram Bot</title>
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
        .header h1 { display: inline-block; }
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
        .nav a:hover, .nav a.active { background: #764ba2; }
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card h2 {
            margin-bottom: 20px;
            color: #333;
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
        .text-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
        }
        .text-item h3 {
            color: #333;
            margin-bottom: 10px;
        }
        .text-item p {
            color: #666;
            font-size: 13px;
            margin-bottom: 15px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: 'Courier New', monospace;
            min-height: 120px;
            resize: vertical;
        }
        textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        button {
            padding: 10px 25px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            transition: transform 0.2s;
        }
        button:hover { transform: translateY(-2px); }
        .placeholder-info {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 10px;
            margin-top: 10px;
            font-size: 12px;
            color: #856404;
        }
        .kategorie-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border-radius: 5px;
            margin: 30px 0 15px 0;
        }
        .kategorie-header:first-child { margin-top: 0; }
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
            <a href="bot-config.php">⚙️ Bot-Konfiguration</a>
            <a href="users.php">👥 Benutzer</a>
            <a href="messages.php">💬 Nachrichten</a>
            <a href="artikel.php">📦 Artikel</a>
            <a href="texte.php" class="active">📝 Texte</a>
            <a href="keyboards.php">⌨️ Keyboards</a>
            <a href="broadcast.php">📢 Broadcast</a>
            <a href="reset.php">🔄 Reset</a>
        </div>
        
        <?php if ($success): ?>
            <div class="success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <div class="card">
            <h2>📝 Bot-Texte verwalten</h2>
            
            <div class="info-box">
                <strong>💡 Hinweis:</strong> Hier kannst du alle Texte deines Bots anpassen. 
                Der Bot wird nach dem Speichern automatisch neu gestartet. ⚡
                <br><br>
                <strong>Platzhalter:</strong><br>
                • <code>{NAME}</code> = Vorname des Users<br>
                • <code>{CHATID}</code> = Chat-ID des Users<br>
                • <code>{ARTIKEL}</code> = Artikel-Name<br>
                • <code>{PREIS}</code> = Formatierter Preis<br>
            </div>
            
            <?php 
            $current_kategorie = '';
            while ($text = $texte_result->fetch_assoc()): 
                if ($current_kategorie !== $text['kategorie']):
                    $current_kategorie = $text['kategorie'];
                    $kategorie_namen = [
                        'start' => '🚀 Start & Willkommen',
                        'navigation' => '🧭 Navigation',
                        'kaufen' => '🛒 Kaufen & Buchen',
                        'kontakt' => '📞 Kontakt',
                        'info' => 'ℹ️ Informationen',
                        'befehle' => '⌨️ Befehle',
                        'buttons' => '🔘 Button-Texte',
                        'allgemein' => '📋 Allgemein'
                    ];
                    echo '<div class="kategorie-header"><h3>' . ($kategorie_namen[$current_kategorie] ?? $current_kategorie) . '</h3></div>';
                endif;
            ?>
            
            <div class="text-item">
                <h3><?= htmlspecialchars($text['text_label']) ?></h3>
                <p><?= htmlspecialchars($text['beschreibung']) ?></p>
                
                <form method="POST">
                    <input type="hidden" name="text_id" value="<?= $text['id'] ?>">
                    
                    <div class="form-group">
                        <label>Text:</label>
                        <textarea name="text_inhalt" rows="5"><?= htmlspecialchars($text['text_inhalt']) ?></textarea>
                        
                        <?php if (strpos($text['text_inhalt'], '{') !== false): ?>
                            <div class="placeholder-info">
                                <strong>📌 Verwendete Platzhalter:</strong>
                                <?php
                                preg_match_all('/{([^}]+)}/', $text['text_inhalt'], $matches);
                                echo implode(', ', array_map(function($m) { return "<code>{" . $m . "}</code>"; }, array_unique($matches[1])));
                                ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" name="save_text">💾 Speichern</button>
                </form>
            </div>
            
            <?php endwhile; ?>
        </div>
    </div>
</body>
</html>
