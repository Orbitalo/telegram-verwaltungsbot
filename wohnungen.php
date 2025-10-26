<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$mysqli->set_charset('utf8mb4');

$message = '';

// Wohnung löschen
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Prüfen ob vermietet
    $check = $mysqli->query("SELECT COUNT(*) as c FROM mieter WHERE wohnung_id=$id AND status='aktiv'")->fetch_assoc();
    
    if ($check['c'] > 0) {
        $message = '<div class="alert error">❌ Wohnung kann nicht gelöscht werden! Sie ist aktuell vermietet.</div>';
    } else {
        $mysqli->query("DELETE FROM wohnungen WHERE id=$id");
        $message = '<div class="alert success">✅ Wohnung gelöscht!</div>';
    }
}

// Wohnung hinzufügen/bearbeiten
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $mysqli->real_escape_string($_POST['name']);
    $adresse = $mysqli->real_escape_string($_POST['adresse']);
    $groesse = (float)$_POST['groesse'];
    $zimmer = $mysqli->real_escape_string($_POST['zimmer']);
    $miete = (float)$_POST['miete'];
    $nebenkosten = (float)$_POST['nebenkosten'];
    $kaution = (float)$_POST['kaution'];
    $beschreibung = $mysqli->real_escape_string($_POST['beschreibung']);
    $bild_url = $mysqli->real_escape_string($_POST['bild_url']);
    $status = $mysqli->real_escape_string($_POST['status']);
    
    if (isset($_POST['id']) && $_POST['id']) {
        $id = (int)$_POST['id'];
        $mysqli->query("UPDATE wohnungen SET 
            name='$name', adresse='$adresse', groesse=$groesse, zimmer='$zimmer',
            miete_monatlich=$miete, nebenkosten=$nebenkosten, kaution=$kaution,
            beschreibung='$beschreibung', bild_url='$bild_url', status='$status'
            WHERE id=$id
        ");
        $message = '<div class="alert success">✅ Wohnung aktualisiert!</div>';
    } else {
        $mysqli->query("INSERT INTO wohnungen 
            (name, adresse, groesse, zimmer, miete_monatlich, nebenkosten, kaution, beschreibung, bild_url, status)
            VALUES ('$name', '$adresse', $groesse, '$zimmer', $miete, $nebenkosten, $kaution, '$beschreibung', '$bild_url', '$status')
        ");
        $message = '<div class="alert success">✅ Wohnung angelegt!</div>';
    }
}

// Wohnung zum Bearbeiten laden
$edit_wohnung = null;
if (isset($_GET['edit'])) {
    $id = (int)$_GET['edit'];
    $edit_wohnung = $mysqli->query("SELECT * FROM wohnungen WHERE id=$id")->fetch_assoc();
}

// Alle Wohnungen laden
$wohnungen = $mysqli->query("SELECT w.*, 
    (SELECT CONCAT(vorname, ' ', nachname) FROM mieter WHERE wohnung_id=w.id AND status='aktiv' LIMIT 1) as mieter_name
    FROM wohnungen w ORDER BY id DESC
");
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Wohnungen - Arakawa Verwaltung</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; background: #f5f7fa; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px 20px;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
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
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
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
            display: inline-block;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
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
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
        }
        
        .form-group textarea {
            min-height: 120px;
            resize: vertical;
            font-family: inherit;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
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
            transition: transform 0.3s, box-shadow 0.3s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-secondary { background: #6c757d; color: white; }
        
        .wohnung-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        
        .wohnung-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .wohnung-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .wohnung-title {
            font-size: 22px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .status-badge {
            padding: 8px 20px;
            border-radius: 25px;
            font-size: 13px;
            font-weight: bold;
        }
        
        .badge-frei { background: #d4edda; color: #155724; }
        .badge-vermietet { background: #cce5ff; color: #004085; }
        .badge-wartung { background: #fff3cd; color: #856404; }
        
        .wohnung-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        
        .wohnung-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏠 Wohnungen verwalten</h1>
    </div>
    
    <div class="nav">
        <a href="dashboard_new.php">📊 Dashboard</a>
        <a href="wohnungen.php" class="active">🏠 Wohnungen</a>
        <a href="mieter.php">👥 Mieter</a>
        <a href="zahlungen.php">💰 Zahlungen</a>
        <a href="admin/dashboard.php">🤖 Bot-System</a>
        <a href="logout.php" style="margin-left: auto;">🚪 Logout</a>
    </div>
    
    <div class="container">
        <?= $message ?>
        
        <div class="form-section">
            <h2><?= $edit_wohnung ? '✏️ Wohnung bearbeiten' : '➕ Neue Wohnung anlegen' ?></h2>
            <br>
            <form method="POST">
                <?php if ($edit_wohnung): ?>
                    <input type="hidden" name="id" value="<?= $edit_wohnung['id'] ?>">
                <?php endif; ?>
                
                <div class="form-group">
                    <label>Wohnungsname *</label>
                    <input type="text" name="name" required 
                           value="<?= htmlspecialchars($edit_wohnung['name'] ?? '') ?>"
                           placeholder="z.B. Studio Jomtien 101">
                </div>
                
                <div class="form-group">
                    <label>Adresse</label>
                    <input type="text" name="adresse" 
                           value="<?= htmlspecialchars($edit_wohnung['adresse'] ?? '') ?>"
                           placeholder="z.B. Arakawa Residence, 1. Stock, Zimmer 101">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Größe (m²)</label>
                        <input type="number" step="0.01" name="groesse" 
                               value="<?= $edit_wohnung['groesse'] ?? '' ?>"
                               placeholder="z.B. 32">
                    </div>
                    
                    <div class="form-group">
                        <label>Zimmer</label>
                        <input type="text" name="zimmer" 
                               value="<?= htmlspecialchars($edit_wohnung['zimmer'] ?? '') ?>"
                               placeholder="z.B. Studio (1 Raum)">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Miete/Monat (€) *</label>
                        <input type="number" step="0.01" name="miete" required 
                               value="<?= $edit_wohnung['miete_monatlich'] ?? '' ?>"
                               placeholder="z.B. 250.00">
                    </div>
                    
                    <div class="form-group">
                        <label>Nebenkosten (€)</label>
                        <input type="number" step="0.01" name="nebenkosten" 
                               value="<?= $edit_wohnung['nebenkosten'] ?? '0' ?>"
                               placeholder="z.B. 30.00">
                    </div>
                    
                    <div class="form-group">
                        <label>Kaution (€)</label>
                        <input type="number" step="0.01" name="kaution" 
                               value="<?= $edit_wohnung['kaution'] ?? '' ?>"
                               placeholder="z.B. 250.00">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" required>
                        <option value="frei" <?= ($edit_wohnung['status'] ?? '') == 'frei' ? 'selected' : '' ?>>🟢 Frei</option>
                        <option value="vermietet" <?= ($edit_wohnung['status'] ?? '') == 'vermietet' ? 'selected' : '' ?>>🔵 Vermietet</option>
                        <option value="wartung" <?= ($edit_wohnung['status'] ?? '') == 'wartung' ? 'selected' : '' ?>>🟡 Wartung</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Beschreibung</label>
                    <textarea name="beschreibung" placeholder="z.B. Modernes Studio mit Pool, WIFI, Klimaanlage..."><?= htmlspecialchars($edit_wohnung['beschreibung'] ?? '') ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Bild-URL (Telegram-Link)</label>
                    <input type="text" name="bild_url" 
                           value="<?= htmlspecialchars($edit_wohnung['bild_url'] ?? '') ?>"
                           placeholder="z.B. https://t.me/arakawa_studio/2">
                </div>
                
                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-success">
                        💾 <?= $edit_wohnung ? 'Speichern' : 'Wohnung anlegen' ?>
                    </button>
                    
                    <?php if ($edit_wohnung): ?>
                        <a href="wohnungen.php" class="btn btn-secondary">❌ Abbrechen</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <h2 style="margin-bottom: 20px; color: #2c3e50;">📋 Alle Wohnungen (<?= $wohnungen->num_rows ?>)</h2>
        
        <?php if ($wohnungen->num_rows == 0): ?>
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 15px;">
                <div style="font-size: 48px; margin-bottom: 20px;">🏠</div>
                <h3 style="color: #7f8c8d; margin-bottom: 10px;">Noch keine Wohnungen vorhanden</h3>
                <p style="color: #95a5a6;">Lege deine erste Wohnung an, um loszulegen!</p>
            </div>
        <?php endif; ?>
        
        <?php while ($w = $wohnungen->fetch_assoc()): ?>
            <div class="wohnung-card">
                <div class="wohnung-header">
                    <div class="wohnung-title">🏠 <?= htmlspecialchars($w['name']) ?></div>
                    <span class="status-badge badge-<?= $w['status'] ?>">
                        <?= $w['status'] == 'frei' ? '🟢 Frei' : ($w['status'] == 'vermietet' ? '🔵 Vermietet' : '🟡 Wartung') ?>
                    </span>
                </div>
                
                <div class="wohnung-details">
                    <div class="detail-item">
                        <strong>📍 Adresse:</strong> <?= htmlspecialchars($w['adresse'] ?: '-') ?>
                    </div>
                    <div class="detail-item">
                        <strong>📏 Größe:</strong> <?= $w['groesse'] ? $w['groesse'] . ' m²' : '-' ?>
                    </div>
                    <div class="detail-item">
                        <strong>🚪 Zimmer:</strong> <?= htmlspecialchars($w['zimmer'] ?: '-') ?>
                    </div>
                    <div class="detail-item">
                        <strong>💰 Miete:</strong> <?= number_format($w['miete_monatlich'], 2, ',', '.') ?>€/Monat
                    </div>
                    <div class="detail-item">
                        <strong>💵 Nebenkosten:</strong> <?= number_format($w['nebenkosten'], 2, ',', '.') ?>€
                    </div>
                    <div class="detail-item">
                        <strong>🔒 Kaution:</strong> <?= number_format($w['kaution'], 2, ',', '.') ?>€
                    </div>
                </div>
                
                <?php if ($w['mieter_name']): ?>
                    <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; border-radius: 10px; margin-top: 15px;">
                        <strong>👤 Aktueller Mieter:</strong> <?= htmlspecialchars($w['mieter_name']) ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($w['beschreibung']): ?>
                    <div style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 10px; color: #666;">
                        <?= nl2br(htmlspecialchars($w['beschreibung'])) ?>
                    </div>
                <?php endif; ?>
                
                <div class="wohnung-actions">
                    <a href="?edit=<?= $w['id'] ?>" class="btn btn-primary">✏️ Bearbeiten</a>
                    <a href="?delete=<?= $w['id'] ?>" class="btn btn-danger" 
                       onclick="return confirm('Wirklich löschen?')">🗑️ Löschen</a>
                    <?php if ($w['status'] == 'frei'): ?>
                        <a href="mieter.php?wohnung=<?= $w['id'] ?>" class="btn btn-success">👤 Vermieten</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
