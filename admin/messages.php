<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

// AJAX Request für neue Nachrichten
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    $mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
    
    $last_id = intval($_GET['last_id'] ?? 0);
    
    $messages = $mysqli->query("
        SELECT m.*, u.first_name, u.last_name, u.username 
        FROM messages m 
        LEFT JOIN users u ON m.chat_id = u.id 
        WHERE m.id > $last_id
        ORDER BY m.created_at DESC
    ");
    
    $result = [];
    while ($msg = $messages->fetch_assoc()) {
        $result[] = $msg;
    }
    
    header('Content-Type: application/json');
    echo json_encode($result);
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');

// Alle Nachrichten laden (neueste zuerst)
$messages = $mysqli->query("
    SELECT m.*, u.first_name, u.last_name, u.username 
    FROM messages m 
    LEFT JOIN users u ON m.chat_id = u.id 
    ORDER BY m.created_at DESC 
    LIMIT 100
");
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nachrichten - Telegram Bot</title>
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
        .message-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 4px solid #667eea;
            animation: slideIn 0.3s ease-out;
        }
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        .message-item.incoming {
            background: #e7f3ff;
            border-left-color: #2196F3;
        }
        .message-item.broadcast {
            background: #fff9e6;
            border-left-color: #ffc107;
        }
        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .message-user {
            font-weight: bold;
            color: #333;
        }
        .message-time {
            color: #999;
            font-size: 12px;
        }
        .message-text {
            color: #555;
            line-height: 1.5;
        }
        .chat-id {
            font-family: monospace;
            background: #e7f3ff;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 12px;
            color: #666;
        }
        .no-messages {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        .message-type {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 3px;
            font-size: 11px;
            font-weight: bold;
            margin-left: 10px;
        }
        .type-incoming {
            background: #d4edda;
            color: #155724;
        }
        .type-broadcast {
            background: #fff3cd;
            color: #856404;
        }
        .auto-refresh {
            background: #d4edda;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .new-badge {
            background: #28a745;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            margin-left: 10px;
            animation: pulse 1s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
    </style>
    <script>
        let lastMessageId = <?= $messages->num_rows > 0 ? $messages->fetch_assoc()['id'] ?? 0 : 0 ?>;
        
        function checkNewMessages() {
            fetch('messages.php?ajax=1&last_id=' + lastMessageId)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        // Neue Nachrichten vorhanden
                        data.reverse().forEach(msg => {
                            addMessageToTop(msg);
                            lastMessageId = Math.max(lastMessageId, msg.id);
                        });
                        
                        // Sound abspielen (optional)
                        // new Audio('notification.mp3').play();
                    }
                })
                .catch(error => console.error('Fehler:', error));
        }
        
        function addMessageToTop(msg) {
            const container = document.getElementById('messagesContainer');
            const messageDiv = document.createElement('div');
            messageDiv.className = 'message-item ' + msg.message_type;
            
            const userName = (msg.first_name || 'Unbekannt') + ' ' + (msg.last_name || '');
            const userNameHtml = msg.username ? userName + ' <small>@' + msg.username + '</small>' : userName;
            
            const date = new Date(msg.created_at);
            const timeStr = date.toLocaleString('de-DE');
            
            messageDiv.innerHTML = `
                <div class="message-header">
                    <div>
                        <span class="message-user">${userNameHtml}</span>
                        <span class="chat-id">${msg.chat_id}</span>
                        <span class="message-type type-${msg.message_type}">
                            ${msg.message_type.toUpperCase()}
                        </span>
                        <span class="new-badge">NEU</span>
                    </div>
                    <span class="message-time">${timeStr}</span>
                </div>
                <div class="message-text">
                    ${escapeHtml(msg.message_text)}
                </div>
            `;
            
            container.insertBefore(messageDiv, container.firstChild);
            
            // "NEU" Badge nach 3 Sekunden entfernen
            setTimeout(() => {
                const badge = messageDiv.querySelector('.new-badge');
                if (badge) badge.remove();
            }, 3000);
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML.replace(/\n/g, '<br>');
        }
        
        // Alle 2 Sekunden nach neuen Nachrichten prüfen
        setInterval(checkNewMessages, 2000);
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
            <a href="messages.php" class="active">💬 Nachrichten</a>
            <a href="artikel.php">📦 Artikel</a>
            <a href="texte.php">📝 Texte</a>
            <a href="keyboards.php">⌨️ Keyboards</a>
            <a href="broadcast.php">📢 Broadcast</a>
            <a href="reset.php">🔄 Reset</a>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">💬 Eingehende Nachrichten</h2>
            
            <div class="auto-refresh">
                🔄 Live-Update aktiv - Neue Nachrichten erscheinen automatisch (alle 2 Sekunden)
            </div>
            
            <div id="messagesContainer">
                <?php if ($messages->num_rows > 0): ?>
                    <?php 
                    $messages->data_seek(0); // Reset pointer
                    while ($msg = $messages->fetch_assoc()): 
                    ?>
                        <div class="message-item <?= $msg['message_type'] ?>">
                            <div class="message-header">
                                <div>
                                    <span class="message-user">
                                        <?= htmlspecialchars($msg['first_name'] ?? 'Unbekannt') ?>
                                        <?= htmlspecialchars($msg['last_name'] ?? '') ?>
                                    </span>
                                    <?php if ($msg['username']): ?>
                                        <small>@<?= htmlspecialchars($msg['username']) ?></small>
                                    <?php endif; ?>
                                    <span class="chat-id"><?= $msg['chat_id'] ?></span>
                                    <span class="message-type type-<?= $msg['message_type'] ?>">
                                        <?= strtoupper($msg['message_type']) ?>
                                    </span>
                                </div>
                                <span class="message-time">
                                    <?= date('d.m.Y H:i:s', strtotime($msg['created_at'])) ?>
                                </span>
                            </div>
                            <div class="message-text">
                                <?= nl2br(htmlspecialchars($msg['message_text'])) ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-messages">
                        <p>📭 Noch keine Nachrichten empfangen</p>
                        <p style="margin-top: 10px; font-size: 14px;">Nachrichten erscheinen hier automatisch.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
