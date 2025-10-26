<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');

// Alle Benutzer laden
$users = $mysqli->query("SELECT * FROM users ORDER BY last_interaction DESC");
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benutzer - Telegram Bot</title>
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
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }
        th {
            background: #667eea;
            color: white;
            font-weight: 500;
        }
        tr:hover {
            background: #f5f5f5;
        }
        .chat-id {
            font-family: monospace;
            background: #e7f3ff;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 13px;
        }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
        }
        .no-users {
            text-align: center;
            padding: 40px;
            color: #999;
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
            <a href="bot-config.php">⚙️ Bot-Konfiguration</a>
            <a href="users.php" class="active">👥 Benutzer</a>
            <a href="artikel.php">📦 Artikel</a>
            <a href="texte.php">📝 Texte</a>
            <a href="keyboards.php">⌨️ Keyboards</a>
            <a href="broadcast.php">📢 Broadcast</a>
            <a href="reset.php">🔄 Reset</a>
        </div>
        
        <div class="card">
            <h2 style="margin-bottom: 20px;">👥 Registrierte Benutzer</h2>
            
            <div class="info-box">
                <strong>ℹ️ Hinweis:</strong> Benutzer werden automatisch erfasst, sobald sie deinen Bot kontaktieren. Die Chat-ID wird hier angezeigt und kann für den Broadcast verwendet werden.
            </div>
            
            <?php if ($users->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Chat-ID</th>
                            <th>Vorname</th>
                            <th>Nachname</th>
                            <th>Username</th>
                            <th>Letzte Interaktion</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($user = $users->fetch_assoc()): ?>
                            <tr>
                                <td><span class="chat-id"><?= htmlspecialchars($user['id']) ?></span></td>
                                <td><?= htmlspecialchars($user['first_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($user['last_name'] ?? '-') ?></td>
                                <td><?= htmlspecialchars($user['username'] ? '@' . $user['username'] : '-') ?></td>
                                <td><?= date('d.m.Y H:i', strtotime($user['last_interaction'])) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-users">
                    <p>👤 Noch keine Benutzer registriert</p>
                    <p style="margin-top: 10px; font-size: 14px;">Benutzer erscheinen hier, sobald sie deinen Bot kontaktieren.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
