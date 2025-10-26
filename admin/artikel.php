<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$success = '';
$error = '';

// Bot manuell starten
if (isset($_GET['restart_bot'])) {
    shell_exec('sudo systemctl restart telegram-bot 2>&1');
    header('Location: artikel.php');
    exit;
}

// Erfolgsmeldung nach Löschen
if (isset($_GET['deleted'])) {
    $success = '✅ Artikel erfolgreich gelöscht!';
}

// Artikel löschen (robust mit Redirect)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    if ($id <= 0) {
        $error = '❌ Ungültige Artikel-ID.';
    } else {
        $stmt_del = $mysqli->prepare("DELETE FROM artikel WHERE id = ?");
        if ($stmt_del) {
            $stmt_del->bind_param("i", $id);
            if ($stmt_del->execute()) {
                // Erfolgreich gelöscht - Redirect verhindert Doppelaufruf
                header('Location: artikel.php?deleted=1');
                exit;
            } else {
                $error = '❌ Löschen fehlgeschlagen: ' . $stmt_del->error;
            }
            $stmt_del->close();
        } else {
            $error = '❌ Datenbankfehler: ' . $mysqli->error;
        }
    }
}

// Artikel speichern/aktualisieren
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_artikel'])) {
    $id = !empty($_POST['artikel_id']) ? intval($_POST['artikel_id']) : null;
    $callback_data = trim($_POST['callback_data'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $preis = floatval($_POST['preis'] ?? 0);
    $beschreibung = trim($_POST['beschreibung'] ?? '');
    $button_text = trim($_POST['button_text'] ?? '');
    $lieferzeit = trim($_POST['lieferzeit'] ?? '');
    $bewertung = trim($_POST['bewertung'] ?? '');
    $features = trim($_POST['features'] ?? '');
    $bild_url = trim($_POST['bild_url'] ?? '');
    $aktiv = isset($_POST['aktiv']) ? 1 : 0;
    
    // Validierung
    if (empty($name) || empty($button_text) || empty($callback_data)) {
        $error = '❌ Name, Button-Text und Callback-Daten sind Pflichtfelder!';
    } else {
        if ($id) {
            // Update
            $stmt = $mysqli->prepare("UPDATE artikel SET callback_data=?, name=?, preis=?, beschreibung=?, button_text=?, lieferzeit=?, bewertung=?, features=?, bild_url=?, aktiv=? WHERE id=?");
            if ($stmt) {
                $stmt->bind_param("ssdssssssii", $callback_data, $name, $preis, $beschreibung, $button_text, $lieferzeit, $bewertung, $features, $bild_url, $aktiv, $id);
            }
        } else {
            // Insert
            $stmt = $mysqli->prepare("INSERT INTO artikel (callback_data, name, preis, beschreibung, button_text, lieferzeit, bewertung, features, bild_url, aktiv) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssdssssssi", $callback_data, $name, $preis, $beschreibung, $button_text, $lieferzeit, $bewertung, $features, $bild_url, $aktiv);
            }
        }
        
        if ($stmt && $stmt->execute()) {
            // Bot automatisch neu starten
            shell_exec('sudo systemctl restart telegram-bot 2>&1');
            $success = $id ? '✅ Artikel aktualisiert! Bot wurde neu gestartet.' : '✅ Artikel erstellt! Bot wurde neu gestartet.';
        } else {
            $error = '❌ Speichern fehlgeschlagen: ' . ($stmt ? $stmt->error : $mysqli->error);
        }
        
        if ($stmt) $stmt->close();
    }
}

// Artikel laden (für Bearbeitung)
$edit_artikel = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $result = $mysqli->query("SELECT * FROM artikel WHERE id = $id");
    if ($result) {
        $edit_artikel = $result->fetch_assoc();
    }
}

// Alle Artikel laden
$artikel_list = $mysqli->query("SELECT * FROM artikel ORDER BY reihenfolge ASC, id ASC");

// Bot-Status prüfen
$bot_status = shell_exec('systemctl is-active telegram-bot 2>&1');
$bot_running = trim($bot_status) === 'active';
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Artikel verwalten - Telegram Bot</title>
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
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: 500;
        }
        input[type="text"], input[type="number"], input[type="url"], textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        textarea {
            min-height: 100px;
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
        button:hover { transform: translateY(-2px); }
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
        .artikel-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-left: 4px solid #667eea;
        }
        .artikel-item.inaktiv {
            opacity: 0.6;
            border-left-color: #ccc;
        }
        .artikel-info h3 {
            color: #333;
            margin-bottom: 5px;
        }
        .artikel-info p {
            color: #666;
            font-size: 14px;
            margin: 3px 0;
        }
        .artikel-actions {
            display: flex;
            gap: 10px;
        }
        .btn-edit, .btn-delete {
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
        }
        .btn-edit {
            background: #17a2b8;
            color: white;
        }
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        .status-box {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-size: 14px;
        }
        .status-box.running {
            background: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
        }
        .status-box.stopped {
            background: #f8d7da;
            border-left: 4px solid #dc3545;
            color: #721c24;
        }
        .status-box a {
            color: inherit;
            text-decoration: underline;
            font-weight: bold;
        }
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        @media (max-width: 768px) {
            .form-grid { grid-template-columns: 1fr; }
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
            <a href="users.php">👥 Benutzer</a>
            <a href="messages.php">💬 Nachrichten</a>
            <a href="artikel.php" class="active">📦 Artikel</a>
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
        
        <!-- Bot-Status -->
        <div class="status-box <?= $bot_running ? 'running' : 'stopped' ?>">
            <strong>🤖 Bot-Status:</strong> 
            <?php if ($bot_running): ?>
                ✅ Läuft
            <?php else: ?>
                ❌ Gestoppt - <a href="?restart_bot=1">Jetzt starten</a>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h2><?= $edit_artikel ? '✏️ Artikel bearbeiten' : '➕ Neuen Artikel erstellen' ?></h2>
            
            <div class="info-box">
                <strong>💡 Hinweis:</strong> Hier kannst du alle Texte für deine Artikel selbst bestimmen. 
                Der Bot wird nach dem Speichern automatisch neu gestartet. ⚡
            </div>
            
            <form method="POST">
                <?php if ($edit_artikel): ?>
                    <input type="hidden" name="artikel_id" value="<?= $edit_artikel['id'] ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Artikel-Name *</label>
                        <input type="text" name="name" value="<?= htmlspecialchars($edit_artikel['name'] ?? '') ?>" placeholder="z.B. Luxus Condo Pattaya" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Preis (€) *</label>
                        <input type="number" step="0.01" name="preis" value="<?= $edit_artikel['preis'] ?? '' ?>" placeholder="185000.00" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Button-Text (wird in der Auswahl angezeigt) *</label>
                    <input type="text" name="button_text" value="<?= htmlspecialchars($edit_artikel['button_text'] ?? '') ?>" placeholder="🏢 Luxus Condo Pattaya (185.000€)" required>
                </div>
                
                <div class="form-group">
                    <label>Callback-Daten (technischer Name, keine Leerzeichen) *</label>
                    <input type="text" name="callback_data" value="<?= htmlspecialchars($edit_artikel['callback_data'] ?? '') ?>" placeholder="condo_pattaya_luxus" pattern="[a-z0-9_]+" required>
                    <small style="color: #666;">Nur Kleinbuchstaben, Zahlen und Unterstriche</small>
                </div>
                
                <div class="form-group">
                    <label>Beschreibung (wird nach dem Namen angezeigt)</label>
                    <textarea name="beschreibung" placeholder="Traumhafte Luxus-Wohnung mit direktem Meerblick..."><?= htmlspecialchars($edit_artikel['beschreibung'] ?? '') ?></textarea>
                </div>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label>Lieferzeit</label>
                        <input type="text" name="lieferzeit" value="<?= htmlspecialchars($edit_artikel['lieferzeit'] ?? '') ?>" placeholder="Sofort verfügbar">
                    </div>
                    
                    <div class="form-group">
                        <label>Bewertung</label>
                        <input type="text" name="bewertung" value="<?= htmlspecialchars($edit_artikel['bewertung'] ?? '') ?>" placeholder="Top-Lage">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Features (eine pro Zeile, mit • am Anfang)</label>
                    <textarea name="features" placeholder="• 85 m² Wohnfläche&#10;• 2 Schlafzimmer + 2 Badezimmer&#10;• Großer Balkon mit Meerblick"><?= htmlspecialchars($edit_artikel['features'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Bild-URL (optional) 📸</label>
                    <input type="url" name="bild_url" value="<?= htmlspecialchars($edit_artikel['bild_url'] ?? '') ?>" placeholder="https://t.me/deinkanal/123">
                    <small style="color: #666; display: block; margin-top: 5px;">
                        💡 <strong>Tipp:</strong> Poste dein Bild in einem Telegram-Kanal → Rechtsklick → "Link kopieren" → Hier einfügen
                    </small>
                </div>
                
                <div class="form-group checkbox-group">
                    <input type="checkbox" name="aktiv" id="aktiv" <?= ($edit_artikel['aktiv'] ?? 1) ? 'checked' : '' ?>>
                    <label for="aktiv" style="margin: 0;">Artikel ist aktiv (wird im Shop angezeigt)</label>
                </div>
                
                <button type="submit" name="save_artikel">
                    💾 <?= $edit_artikel ? 'Artikel aktualisieren' : 'Artikel erstellen' ?>
                </button>
                
                <?php if ($edit_artikel): ?>
                    <a href="artikel.php" style="margin-left: 10px; padding: 12px 30px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px; display: inline-block;">Abbrechen</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="card">
            <h2>📦 Alle Artikel</h2>
            
            <?php if ($artikel_list && $artikel_list->num_rows > 0): ?>
                <?php while ($artikel = $artikel_list->fetch_assoc()): ?>
                    <div class="artikel-item <?= $artikel['aktiv'] ? '' : 'inaktiv' ?>">
                        <div class="artikel-info">
                            <h3>
                                <?= htmlspecialchars($artikel['name']) ?>
                                <?= $artikel['aktiv'] ? '' : '<span style="color: #999;">(Inaktiv)</span>' ?>
                            </h3>
                            <p><strong>💰 Preis:</strong> <?= number_format($artikel['preis'], 2, ',', '.') ?>€</p>
                            <p><strong>📦 Lieferzeit:</strong> <?= htmlspecialchars($artikel['lieferzeit']) ?></p>
                            <p><strong>⭐ Bewertung:</strong> <?= htmlspecialchars($artikel['bewertung']) ?></p>
                            <p><strong>🔗 Callback:</strong> <code><?= htmlspecialchars($artikel['callback_data']) ?></code></p>
                            <?php if (!empty($artikel['bild_url'])): ?>
                                <p><strong>📸 Bild:</strong> <a href="<?= htmlspecialchars($artikel['bild_url']) ?>" target="_blank" style="color: #667eea;">Link ansehen</a></p>
                            <?php endif; ?>
                        </div>
                        <div class="artikel-actions">
                            <a href="?edit=<?= $artikel['id'] ?>" class="btn-edit">✏️ Bearbeiten</a>
                            <a href="?delete=<?= $artikel['id'] ?>" class="btn-delete" onclick="return confirm('Artikel wirklich löschen?')">🗑️ Löschen</a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 40px;">Noch keine Artikel erstellt</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
