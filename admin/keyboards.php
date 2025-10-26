<?php
session_start();
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: ../index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$success = '';
$error = '';

// Keyboard + Callbacks gleichzeitig speichern
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_keyboard_with_callbacks'])) {
    $name = trim($_POST['keyboard_name'] ?? '');
    $keyboard_data = $_POST['keyboard_data'] ?? '';
    $callbacks_json = $_POST['callbacks_data'] ?? '[]';
    
    if (empty($name) || empty($keyboard_data)) {
        $error = 'Name und mindestens ein Button sind erforderlich!';
    } else {
        // Keyboard speichern
        $stmt = $mysqli->prepare("INSERT INTO keyboards (name, keyboard_data) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $keyboard_data);
        
        if ($stmt->execute()) {
            // Callbacks speichern
            $callbacks = json_decode($callbacks_json, true);
            $saved_callbacks = 0;
            
            foreach ($callbacks as $callback_data => $response_text) {
                if (!empty($callback_data) && !empty($response_text)) {
                    $stmt_cb = $mysqli->prepare("INSERT INTO callback_responses (callback_data, response_text) VALUES (?, ?) ON DUPLICATE KEY UPDATE response_text = ?");
                    $stmt_cb->bind_param("sss", $callback_data, $response_text, $response_text);
                    if ($stmt_cb->execute()) {
                        $saved_callbacks++;
                    }
                }
            }
            
            $success = "✅ Keyboard gespeichert! $saved_callbacks Callback-Antworten konfiguriert!";
        } else {
            $error = 'Fehler beim Speichern!';
        }
    }
}

// Keyboard löschen
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $mysqli->query("DELETE FROM keyboards WHERE id = $id");
    $success = 'Keyboard gelöscht!';
}

// Callback löschen
if (isset($_GET['delete_callback'])) {
    $id = intval($_GET['delete_callback']);
    $mysqli->query("DELETE FROM callback_responses WHERE id = $id");
    $success = 'Button-Antwort gelöscht!';
}

$keyboards = $mysqli->query("SELECT * FROM keyboards ORDER BY created_at DESC");
$callbacks = $mysqli->query("SELECT * FROM callback_responses ORDER BY callback_data ASC");
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keyboards - Telegram Bot</title>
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
            max-width: 1400px;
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
        input[type="text"], textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        textarea {
            min-height: 80px;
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
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 14px;
        }
        
        .keyboard-builder {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-top: 20px;
        }
        .builder-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
        }
        .builder-section h3 {
            margin-bottom: 15px;
            color: #333;
        }
        .button-row {
            background: white;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 10px;
            border: 2px solid #e0e0e0;
        }
        .button-row-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .button-row-header strong { color: #667eea; }
        .small-btn {
            padding: 5px 10px;
            font-size: 12px;
            background: #6c757d;
        }
        .small-btn.delete { background: #dc3545; }
        .button-in-row {
            background: #e7f3ff;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .button-in-row:last-child { margin-bottom: 0; }
        .button-preview { flex: 1; }
        .button-preview strong {
            display: block;
            color: #333;
            margin-bottom: 3px;
        }
        .button-preview small {
            color: #666;
            font-size: 11px;
        }
        .add-button-to-row {
            width: 100%;
            padding: 8px;
            font-size: 14px;
            background: #28a745;
            margin-top: 8px;
        }
        .preview-area {
            background: #0088cc;
            padding: 20px;
            border-radius: 10px;
            color: white;
        }
        .preview-message {
            background: white;
            color: #333;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        .preview-keyboard {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .preview-row {
            display: flex;
            gap: 8px;
        }
        .preview-button {
            flex: 1;
            background: white;
            color: #0088cc;
            padding: 10px;
            border-radius: 5px;
            text-align: center;
            font-weight: 500;
        }
        .add-row-btn {
            background: #17a2b8;
            width: 100%;
            margin-top: 10px;
        }
        
        .list-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .list-item h4 {
            margin-bottom: 5px;
            color: #333;
        }
        .list-item small {
            color: #666;
            font-family: monospace;
        }
        .delete-btn {
            background: #dc3545;
            padding: 8px 15px;
            font-size: 14px;
            text-decoration: none;
            color: white;
            border-radius: 5px;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
        }
        .modal-content {
            background: white;
            margin: 3% auto;
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 700px;
            max-height: 85vh;
            overflow-y: auto;
        }
        .modal-content h3 { margin-bottom: 20px; }
        .modal-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        .modal-buttons button { flex: 1; }
        .cancel-btn { background: #6c757d; }
        input[type="radio"] { margin-right: 8px; }
        .radio-option { margin-bottom: 10px; }
        
        .callback-config {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
        }
        .callback-config h4 {
            color: #856404;
            margin-bottom: 10px;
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
            <a href="artikel.php">📦 Artikel</a>
            <a href="texte.php">📝 Texte</a>
            <a href="keyboards.php" class="active">⌨️ Keyboards</a>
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
            <h2>⌨️ Neues Keyboard mit Antworten erstellen</h2>
            
            <div class="info-box">
                <strong>✨ Neu!</strong> Beim Hinzufügen eines Buttons kannst du direkt die Antwort konfigurieren. Alles auf einmal - kein Hin-und-Her mehr!
            </div>
            
            <form method="POST" id="keyboardForm">
                <div class="form-group">
                    <label>Keyboard-Name *</label>
                    <input type="text" name="keyboard_name" id="keyboardName" placeholder="z.B. Artikel Auswahl" required>
                </div>
                
                <div class="keyboard-builder">
                    <div class="builder-section">
                        <h3>🔨 Keyboard Builder</h3>
                        <div id="rowsContainer"></div>
                        <button type="button" class="add-row-btn" onclick="addRow()">➕ Neue Zeile</button>
                    </div>
                    
                    <div class="builder-section">
                        <h3>👁️ Vorschau</h3>
                        <div class="preview-area">
                            <div class="preview-message">
                                <strong id="previewName">Dein Keyboard</strong>
                            </div>
                            <div class="preview-keyboard" id="previewKeyboard">
                                <p style="text-align: center; opacity: 0.7;">Keine Buttons</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <input type="hidden" name="keyboard_data" id="keyboardData">
                <input type="hidden" name="callbacks_data" id="callbacksData">
                <button type="submit" name="save_keyboard_with_callbacks" style="margin-top: 20px;">💾 Keyboard + Antworten speichern</button>
            </form>
        </div>
        
        <div class="card">
            <h2>📦 Gespeicherte Keyboards</h2>
            <?php if ($keyboards->num_rows > 0): ?>
                <?php while ($kb = $keyboards->fetch_assoc()): ?>
                    <div class="list-item">
                        <div>
                            <h4><?= htmlspecialchars($kb['name']) ?></h4>
                            <small>Erstellt: <?= date('d.m.Y H:i', strtotime($kb['created_at'])) ?></small>
                        </div>
                        <a href="?delete=<?= $kb['id'] ?>" class="delete-btn" onclick="return confirm('Wirklich löschen?')">🗑️</a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 20px;">Noch keine Keyboards erstellt</p>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <h2>💬 Alle Callback-Antworten</h2>
            <?php if ($callbacks->num_rows > 0): ?>
                <?php while ($cb = $callbacks->fetch_assoc()): ?>
                    <div class="list-item">
                        <div>
                            <h4><?= htmlspecialchars($cb['callback_data']) ?></h4>
                            <small><?= htmlspecialchars(substr($cb['response_text'], 0, 60)) ?>...</small>
                        </div>
                        <a href="?delete_callback=<?= $cb['id'] ?>" class="delete-btn" onclick="return confirm('Wirklich löschen?')">🗑️</a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 20px;">Noch keine Antworten konfiguriert</p>
            <?php endif; ?>
        </div>
    </div>
    
    <div id="buttonModal" class="modal">
        <div class="modal-content">
            <h3>➕ Button hinzufügen + Antwort konfigurieren</h3>
            
            <div class="form-group">
                <label>Button-Text *</label>
                <input type="text" id="buttonText" placeholder="z.B. 📦 Artikel A">
            </div>
            
            <div class="form-group">
                <label>Button-Typ *</label>
                <div class="radio-option">
                    <label>
                        <input type="radio" name="buttonType" value="callback" checked>
                        Callback (Aktion im Bot)
                    </label>
                </div>
                <div class="radio-option">
                    <label>
                        <input type="radio" name="buttonType" value="url">
                        URL (Link öffnen)
                    </label>
                </div>
            </div>
            
            <div class="form-group" id="callbackGroup">
                <label>Callback-Daten *</label>
                <input type="text" id="buttonCallback" placeholder="z.B. artikel_a">
            </div>
            
            <div class="form-group" id="urlGroup" style="display: none;">
                <label>URL *</label>
                <input type="text" id="buttonUrl" placeholder="https://example.com">
            </div>
            
            <div class="callback-config" id="callbackResponseGroup">
                <h4>💬 Button-Antwort (wird gesendet wenn Button geklickt wird)</h4>
                <div class="form-group">
                    <label>Antwort-Text</label>
                    <textarea id="buttonResponse" placeholder="z.B.: Artikel A ausgewählt!

Preis: 29,99€
Lieferzeit: 2-3 Tage

Was möchtest du tun?"></textarea>
                    <small style="color: #856404; display: block; margin-top: 5px;">
                        💡 Platzhalter: {CHAT_ID} wird durch die Chat-ID ersetzt
                    </small>
                </div>
            </div>
            
            <div class="modal-buttons">
                <button type="button" class="cancel-btn" onclick="closeModal()">Abbrechen</button>
                <button type="button" onclick="saveButton()">✅ Button + Antwort hinzufügen</button>
            </div>
        </div>
    </div>
    
    <script>
        let rows = [];
        let callbacks = {};
        let currentRowIndex = null;
        
        document.querySelectorAll('input[name="buttonType"]').forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'callback') {
                    document.getElementById('callbackGroup').style.display = 'block';
                    document.getElementById('urlGroup').style.display = 'none';
                    document.getElementById('callbackResponseGroup').style.display = 'block';
                } else {
                    document.getElementById('callbackGroup').style.display = 'none';
                    document.getElementById('urlGroup').style.display = 'block';
                    document.getElementById('callbackResponseGroup').style.display = 'none';
                }
            });
        });
        
        document.getElementById('keyboardName').addEventListener('input', function() {
            document.getElementById('previewName').textContent = this.value || 'Dein Keyboard';
        });
        
        function addRow() {
            rows.push([]);
            renderRows();
        }
        
        function deleteRow(index) {
            if (confirm('Diese Zeile wirklich löschen?')) {
                rows.splice(index, 1);
                renderRows();
            }
        }
        
        function openButtonModal(rowIndex) {
            currentRowIndex = rowIndex;
            document.getElementById('buttonText').value = '';
            document.getElementById('buttonCallback').value = '';
            document.getElementById('buttonUrl').value = '';
            document.getElementById('buttonResponse').value = '';
            document.querySelector('input[name="buttonType"][value="callback"]').checked = true;
            document.getElementById('callbackGroup').style.display = 'block';
            document.getElementById('urlGroup').style.display = 'none';
            document.getElementById('callbackResponseGroup').style.display = 'block';
            document.getElementById('buttonModal').style.display = 'block';
        }
        
        function closeModal() {
            document.getElementById('buttonModal').style.display = 'none';
        }
        
        function saveButton() {
            const text = document.getElementById('buttonText').value.trim();
            const type = document.querySelector('input[name="buttonType"]:checked').value;
            const callback = document.getElementById('buttonCallback').value.trim();
            const url = document.getElementById('buttonUrl').value.trim();
            const response = document.getElementById('buttonResponse').value.trim();
            
            if (!text) {
                alert('Bitte Button-Text eingeben!');
                return;
            }
            
            if (type === 'callback') {
                if (!callback) {
                    alert('Bitte Callback-Daten eingeben!');
                    return;
                }
                
                const button = {
                    text: text,
                    callback_data: callback
                };
                
                // Callback-Antwort speichern (auch wenn leer)
                if (response) {
                    callbacks[callback] = response;
                }
                
                rows[currentRowIndex].push(button);
            } else {
                if (!url) {
                    alert('Bitte URL eingeben!');
                    return;
                }
                
                rows[currentRowIndex].push({
                    text: text,
                    url: url
                });
            }
            
            renderRows();
            closeModal();
        }
        
        function deleteButton(rowIndex, buttonIndex) {
            const button = rows[rowIndex][buttonIndex];
            if (button.callback_data && callbacks[button.callback_data]) {
                delete callbacks[button.callback_data];
            }
            rows[rowIndex].splice(buttonIndex, 1);
            renderRows();
        }
        
        function renderRows() {
            const container = document.getElementById('rowsContainer');
            container.innerHTML = '';
            
            rows.forEach((row, rowIndex) => {
                const rowDiv = document.createElement('div');
                rowDiv.className = 'button-row';
                
                const header = document.createElement('div');
                header.className = 'button-row-header';
                header.innerHTML = `
                    <strong>Zeile ${rowIndex + 1}</strong>
                    <button type="button" class="small-btn delete" onclick="deleteRow(${rowIndex})">🗑️</button>
                `;
                rowDiv.appendChild(header);
                
                row.forEach((button, buttonIndex) => {
                    const buttonDiv = document.createElement('div');
                    buttonDiv.className = 'button-in-row';
                    const actionType = button.callback_data ? 'Callback' : 'URL';
                    const actionValue = button.callback_data || button.url;
                    const hasResponse = button.callback_data && callbacks[button.callback_data] ? ' ✅' : '';
                    buttonDiv.innerHTML = `
                        <div class="button-preview">
                            <strong>${button.text}${hasResponse}</strong>
                            <small>${actionType}: ${actionValue}</small>
                        </div>
                        <button type="button" class="small-btn delete" onclick="deleteButton(${rowIndex}, ${buttonIndex})">✕</button>
                    `;
                    rowDiv.appendChild(buttonDiv);
                });
                
                const addBtn = document.createElement('button');
                addBtn.type = 'button';
                addBtn.className = 'add-button-to-row';
                addBtn.textContent = '➕ Button hinzufügen';
                addBtn.onclick = () => openButtonModal(rowIndex);
                rowDiv.appendChild(addBtn);
                
                container.appendChild(rowDiv);
            });
            
            updatePreview();
            updateHiddenFields();
        }
        
        function updatePreview() {
            const preview = document.getElementById('previewKeyboard');
            
            if (rows.length === 0 || rows.every(row => row.length === 0)) {
                preview.innerHTML = '<p style="text-align: center; opacity: 0.7;">Keine Buttons</p>';
                return;
            }
            
            preview.innerHTML = '';
            
            rows.forEach(row => {
                if (row.length > 0) {
                    const rowDiv = document.createElement('div');
                    rowDiv.className = 'preview-row';
                    
                    row.forEach(button => {
                        const btnDiv = document.createElement('div');
                        btnDiv.className = 'preview-button';
                        btnDiv.textContent = button.text;
                        rowDiv.appendChild(btnDiv);
                    });
                    
                    preview.appendChild(rowDiv);
                }
            });
        }
        
        function updateHiddenFields() {
            const filteredRows = rows.filter(row => row.length > 0);
            document.getElementById('keyboardData').value = JSON.stringify(filteredRows);
            document.getElementById('callbacksData').value = JSON.stringify(callbacks);
        }
        
        window.onclick = function(event) {
            const modal = document.getElementById('buttonModal');
            if (event.target == modal) {
                closeModal();
            }
        }
        
        addRow();
    </script>
</body>
</html>
