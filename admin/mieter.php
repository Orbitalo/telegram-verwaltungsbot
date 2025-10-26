<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    header('Location: ../index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$mysqli->set_charset('utf8mb4');

$message = '';

// Mieter löschen
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Wohnung auf "frei" setzen
    $mieter = $mysqli->query("SELECT wohnung_id FROM mieter WHERE id=$id")->fetch_assoc();
    if ($mieter) {
        $mysqli->query("UPDATE wohnungen SET status='frei' WHERE id=" . $mieter['wohnung_id']);
    }
    
    // Mieter löschen (Zahlungen werden automatisch durch CASCADE gelöscht)
    $mysqli->query("DELETE FROM mieter WHERE id=$id");
    $message = '<div class="alert success">✅ Mieter gelöscht! Wohnung ist jetzt frei.</div>';
}

// Mieter hinzufügen/bearbeiten
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $wohnung_id = (int)$_POST['wohnung_id'];
    $vorname = $mysqli->real_escape_string($_POST['vorname']);
    $nachname = $mysqli->real_escape_string($_POST['nachname']);
    $chat_id = $_POST['chat_id'] ? (int)$_POST['chat_id'] : null;
    $telefon = $mysqli->real_escape_string($_POST['telefon']);
    $email = $mysqli->real_escape_string($_POST['email']);
    $einzugsdatum = $_POST['einzugsdatum'];
    $vertrag_bis = $_POST['vertrag_bis'];
    $kaution_bezahlt = isset($_POST['kaution_bezahlt']) ? 1 : 0;
    $kaution_betrag = (float)$_POST['kaution_betrag'];
    $notizen = $mysqli->real_escape_string($_POST['notizen']);
    
    if (isset($_POST['id']) && $_POST['id']) {
        // Bearbeiten
        $id = (int)$_POST['id'];
        $mysqli->query("UPDATE mieter SET 
            wohnung_id=$wohnung_id, vorname='$vorname', nachname='$nachname',
            chat_id=" . ($chat_id ? $chat_id : 'NULL') . ", telefon='$telefon', email='$email',
            einzugsdatum='$einzugsdatum', vertrag_bis='$vertrag_bis',
            kaution_bezahlt=$kaution_bezahlt, kaution_betrag=$kaution_betrag,
            notizen='$notizen'
            WHERE id=$id
        ");
        $message = '<div class="alert success">✅ Mieter aktualisiert!</div>';
    } else {
        // Neu anlegen
        $mysqli->query("INSERT INTO mieter 
            (wohnung_id, vorname, nachname, chat_id, telefon, email, einzugsdatum, vertrag_bis, kaution_bezahlt, kaution_betrag, notizen)
            VALUES ($wohnung_id, '$vorname', '$nachname', " . ($chat_id ? $chat_id : 'NULL') . ", '$telefon', '$email', '$einzugsdatum', '$vertrag_bis', $kaution_bezahlt, $kaution_betrag, '$notizen')
        ");
        
        $mieter_id = $mysqli->insert_id;
        
        // Wohnung auf "vermietet" setzen
        $mysqli->query("UPDATE wohnungen SET status='vermietet' WHERE id=$wohnung_id");
        
        // 12 Zahlungen automatisch erstellen
        $wohnung = $mysqli->query("SELECT miete_monatlich, nebenkosten FROM wohnungen WHERE id=$wohnung_id")->fetch_assoc();
        $miete = $wohnung['miete_monatlich'];
        $nebenkosten = $wohnung['nebenkosten'];
        $gesamt = $miete + $nebenkosten;
        
        $start_datum = new DateTime($einzugsdatum);
        
        for ($i = 0; $i < 12; $i++) {
            $monat = $start_datum->format('Y-m-01');
            $monat_name = $start_datum->format('F Y');
            $faellig = $start_datum->format('Y-m-05'); // Fällig am 5. des Monats
            
            $mysqli->query("INSERT INTO zahlungen 
                (mieter_id, wohnung_id, monat, monat_name, miete_betrag, nebenkosten_betrag, gesamt_betrag, faellig_am)
                VALUES ($mieter_id, $wohnung_id, '$monat', '$monat_name', $miete, $nebenkosten, $gesamt, '$faellig')
            ");
            
            $start_datum->modify('+1 month');
        }
        
        $message = '<div class="alert success">✅ Mieter angelegt! 12 Zahlungen automatisch erstellt.</div>';
    }
}

// Mieter zum Bearbeiten laden
$edit_mieter = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_mieter = $mysqli->query("SELECT * FROM mieter WHERE id=$id")->fetch_assoc();
}

// Vorausgewählte Wohnung (von wohnungen.php)
$selected_wohnung = isset($_GET['wohnung']) ? (int)$_GET['wohnung'] : null;

// Alle Mieter laden
$mieter = $mysqli->query("SELECT m.*, w.name as wohnung_name, w.miete_monatlich, w.nebenkosten
    FROM mieter m
    LEFT JOIN wohnungen w ON m.wohnung_id = w.id
    ORDER BY m.status ASC, m.id DESC
");

// Freie Wohnungen für Dropdown
$freie_wohnungen = $mysqli->query("SELECT * FROM wohnungen WHERE status='frei' OR status='wartung' ORDER BY name");
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Mieter - Arakawa Verwaltung</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; background: #f5f7fa; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
        }
        
        .nav {
            background: #2c3e50;
            padding: 0;
            display: flex;
            gap: 0;
            flex-wrap: wrap;
        }
        
        .nav a {
            color: white;
            text-decoration: none;
            padding: 15px 25px;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }
        
        .nav a:hover { background: #34495e; border-bottom-color: #3498db; }
        .nav a.active { background: #34495e; border-bottom-color: #3498db; }
        
        .container { max-width: 1400px; margin: 30px auto; padding: 0 20px; }
        
        .alert {
            padding: 15px 20px;
            margin-bottom: 25px;
            border-radius: 10px;
            font-weight: 500;
        }
        
        .alert.success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .alert.error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        
        .form-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .form-section h2 {
            margin-bottom: 25px;
            color: #2c3e50;
            border-bottom: 3px solid #3498db;
            padding-bottom: 15px;
        }
        
        .form-group { margin-bottom: 20px; }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
        }
        
        .form-group textarea { min-height: 100px; resize: vertical; }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
            margin: 0;
        }
        
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        
        .mieter-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        
        .mieter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .mieter-title { font-size: 22px; font-weight: bold; color: #2c3e50; }
        
        .status-badge {
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: bold;
        }
        
        .badge-aktiv { background: #d4edda; color: #155724; }
        .badge-ausgezogen { background: #f8d7da; color: #721c24; }
        .badge-gekuendigt { background: #fff3cd; color: #856404; }
        
        .mieter-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .mieter-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>👥 Mieter verwalten</h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">📊 Dashboard</a>
        <a href="wohnungen.php">🏠 Wohnungen</a>
        <a href="mieter.php" class="active">👥 Mieter</a>
        <a href="zahlungen.php">💰 Zahlungen</a>
        <a href="messages.php">💬 Nachrichten</a>
        <a href="logout.php" style="margin-left: auto;">🚪 Logout</a>
    </div>
    
    <div class="container">
        <?= $message ?>
        
        <?php if ($freie_wohnungen->num_rows > 0 || $edit_mieter): ?>
        <div class="form-section">
            <h2><?= $edit_mieter ? '✏️ Mieter bearbeiten' : '➕ Neuen Mieter anlegen' ?></h2>
            <form method="POST">
                <?php if ($edit_mieter): ?>
                    <input type="hidden" name="id" value="<?= $edit_mieter['id'] ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Wohnung auswählen *</label>
                    <select name="wohnung_id" required>
                        <option value="">-- Wohnung wählen --</option>
                        <?php 
                        // Bei Bearbeitung auch die aktuelle Wohnung anzeigen
                        if ($edit_mieter) {
                            $aktuelle_wohnung = $mysqli->query("SELECT * FROM wohnungen WHERE id=" . $edit_mieter['wohnung_id'])->fetch_assoc();
                            echo '<option value="' . $aktuelle_wohnung['id'] . '" selected>' . htmlspecialchars($aktuelle_wohnung['name']) . '</option>';
                        }
                        
                        while ($w = $freie_wohnungen->fetch_assoc()): 
                            $selected = ($selected_wohnung == $w['id']) ? 'selected' : '';
                        ?>
                            <option value="<?= $w['id'] ?>" <?= $selected ?>>
                                <?= htmlspecialchars($w['name']) ?> - <?= number_format($w['miete_monatlich'], 0, ',', '.') ?>€/Monat
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Vorname *</label>
                        <input type="text" name="vorname" required 
                               value="<?= htmlspecialchars($edit_mieter['vorname'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Nachname *</label>
                        <input type="text" name="nachname" required 
                               value="<?= htmlspecialchars($edit_mieter['nachname'] ?? '') ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Telefon</label>
                        <input type="text" name="telefon" 
                               value="<?= htmlspecialchars($edit_mieter['telefon'] ?? '') ?>"
                               placeholder="+855 12 345 678">
                    </div>
                    
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" 
                               value="<?= htmlspecialchars($edit_mieter['email'] ?? '') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Telegram Chat-ID (optional)</label>
                        <input type="number" name="chat_id" 
                               value="<?= $edit_mieter['chat_id'] ?? '' ?>"
                               placeholder="z.B. 674951792">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Einzugsdatum *</label>
                        <input type="date" name="einzugsdatum" required 
                               value="<?= $edit_mieter['einzugsdatum'] ?? date('Y-m-d') ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Vertrag bis</label>
                        <input type="date" name="vertrag_bis" 
                               value="<?= $edit_mieter['vertrag_bis'] ?? '' ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Kaution (€)</label>
                        <input type="number" step="0.01" name="kaution_betrag" 
                               value="<?= $edit_mieter['kaution_betrag'] ?? '' ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>&nbsp;</label>
                        <div class="checkbox-group">
                            <input type="checkbox" name="kaution_bezahlt" id="kaution_bezahlt" 
                                   <?= ($edit_mieter['kaution_bezahlt'] ?? 0) ? 'checked' : '' ?>>
                            <label for="kaution_bezahlt" style="margin: 0;">Kaution bezahlt</label>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Notizen</label>
                    <textarea name="notizen"><?= htmlspecialchars($edit_mieter['notizen'] ?? '') ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-success">
                    💾 <?= $edit_mieter ? 'Speichern' : 'Mieter anlegen & Zahlungen erstellen' ?>
                </button>
                
                <?php if ($edit_mieter): ?>
                    <a href="mieter.php" class="btn btn-secondary">❌ Abbrechen</a>
                <?php endif; ?>
            </form>
        </div>
        <?php else: ?>
        <div class="alert error">
            ❌ Keine freien Wohnungen verfügbar! Bitte lege zuerst <a href="wohnungen.php" style="color: #721c24; font-weight: bold;">Wohnungen</a> an.
        </div>
        <?php endif; ?>
        
        <h2 style="margin-bottom: 20px;">📋 Alle Mieter (<?= $mieter->num_rows ?>)</h2>
        
        <?php if ($mieter->num_rows == 0): ?>
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 15px;">
                <div style="font-size: 48px; margin-bottom: 20px;">👥</div>
                <h3 style="color: #7f8c8d; margin-bottom: 10px;">Noch keine Mieter vorhanden</h3>
                <p style="color: #95a5a6;">Lege deinen ersten Mieter an!</p>
            </div>
        <?php endif; ?>
        
        <?php while ($m = $mieter->fetch_assoc()): ?>
            <div class="mieter-card">
                <div class="mieter-header">
                    <div class="mieter-title">
                        👤 <?= htmlspecialchars($m['vorname'] . ' ' . $m['nachname']) ?>
                    </div>
                    <span class="status-badge badge-<?= $m['status'] ?>">
                        <?= $m['status'] == 'aktiv' ? '🟢 Aktiv' : ($m['status'] == 'ausgezogen' ? '🔴 Ausgezogen' : '🟡 Gekündigt') ?>
                    </span>
                </div>
                
                <div class="mieter-details">
                    <div><strong>🏠 Wohnung:</strong> <?= htmlspecialchars($m['wohnung_name']) ?></div>
                    <div><strong>💰 Miete:</strong> <?= number_format($m['miete_monatlich'] + $m['nebenkosten'], 2, ',', '.') ?>€</div>
                    <div><strong>📅 Einzug:</strong> <?= date('d.m.Y', strtotime($m['einzugsdatum'])) ?></div>
                    <?php if ($m['telefon']): ?>
                        <div><strong>☎️ Telefon:</strong> <?= htmlspecialchars($m['telefon']) ?></div>
                    <?php endif; ?>
                    <?php if ($m['email']): ?>
                        <div><strong>📧 Email:</strong> <?= htmlspecialchars($m['email']) ?></div>
                    <?php endif; ?>
                    <div><strong>🔒 Kaution:</strong> 
                        <?= $m['kaution_bezahlt'] ? '✅ Bezahlt' : '❌ Offen' ?>
                        (<?= number_format($m['kaution_betrag'], 2, ',', '.') ?>€)
                    </div>
                </div>
                
                <?php if ($m['notizen']): ?>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; margin-top: 15px;">
                        <strong>📝 Notizen:</strong><br>
                        <?= nl2br(htmlspecialchars($m['notizen'])) ?>
                    </div>
                <?php endif; ?>
                
                <div class="mieter-actions">
                    <a href="zahlungen.php?mieter=<?= $m['id'] ?>" class="btn btn-primary">💰 Zahlungen</a>
                    <a href="?edit=<?= $m['id'] ?>" class="btn btn-secondary">✏️ Bearbeiten</a>
                    <a href="?delete=<?= $m['id'] ?>" class="btn btn-danger" 
                       onclick="return confirm('Wirklich löschen? Alle Zahlungen werden gelöscht!')">🗑️ Löschen</a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
