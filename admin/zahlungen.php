<?php
session_start();
if (!isset($_SESSION['logged_in'])) {
    header('Location: ../index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$mysqli->set_charset('utf8mb4');

$message = '';

// Zahlung abhaken/rückgängig
if (isset($_POST['toggle_payment'])) {
    $zahlung_id = (int)$_POST['zahlung_id'];
    $current_status = (int)$_POST['current_status'];
    
    if ($current_status == 0) {
        // Bezahlt markieren
        $mysqli->query("UPDATE zahlungen SET 
            bezahlt = 1,
            bezahlt_am = NOW(),
            bezahlt_von = 'admin'
            WHERE id = $zahlung_id
        ");
        $message = '<div class="alert success">✅ Zahlung als bezahlt markiert!</div>';
    } else {
        // Rückgängig machen
        $mysqli->query("UPDATE zahlungen SET 
            bezahlt = 0,
            bezahlt_am = NULL,
            bezahlt_von = NULL
            WHERE id = $zahlung_id
        ");
        $message = '<div class="alert success">↩️ Zahlung rückgängig gemacht!</div>';
    }
}

// Notiz speichern
if (isset($_POST['save_notiz'])) {
    $zahlung_id = (int)$_POST['zahlung_id'];
    $notiz = $mysqli->real_escape_string($_POST['notiz']);
    
    $mysqli->query("UPDATE zahlungen SET notiz = '$notiz' WHERE id = $zahlung_id");
    $message = '<div class="alert success">📝 Notiz gespeichert!</div>';
}

// Filter
$filter_mieter = isset($_GET['mieter']) ? (int)$_GET['mieter'] : 0;
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'alle';

// Alle Mieter für Filter-Dropdown
$alle_mieter = $mysqli->query("SELECT m.id, m.vorname, m.nachname, w.name as wohnung_name 
    FROM mieter m 
    LEFT JOIN wohnungen w ON m.wohnung_id = w.id 
    WHERE m.status = 'aktiv'
    ORDER BY m.nachname, m.vorname
");

// Zahlungen laden
$where = [];
if ($filter_mieter > 0) {
    $where[] = "z.mieter_id = $filter_mieter";
}
if ($filter_status == 'bezahlt') {
    $where[] = "z.bezahlt = 1";
} elseif ($filter_status == 'offen') {
    $where[] = "z.bezahlt = 0";
} elseif ($filter_status == 'ueberfaellig') {
    $where[] = "z.bezahlt = 0 AND z.faellig_am < CURDATE()";
}

$where_sql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$zahlungen = $mysqli->query("SELECT z.*, 
    m.vorname, m.nachname,
    w.name as wohnung_name,
    CASE 
        WHEN z.bezahlt = 1 THEN 'bezahlt'
        WHEN z.bezahlt = 0 AND z.faellig_am < CURDATE() THEN 'ueberfaellig'
        ELSE 'offen'
    END as status_text
    FROM zahlungen z
    LEFT JOIN mieter m ON z.mieter_id = m.id
    LEFT JOIN wohnungen w ON z.wohnung_id = w.id
    $where_sql
    ORDER BY z.monat ASC, m.nachname ASC
");

// Statistiken
$stats = $mysqli->query("SELECT 
    COUNT(*) as gesamt,
    SUM(bezahlt) as bezahlt,
    SUM(CASE WHEN bezahlt = 0 AND faellig_am < CURDATE() THEN 1 ELSE 0 END) as ueberfaellig,
    SUM(gesamt_betrag) as soll,
    SUM(CASE WHEN bezahlt = 1 THEN gesamt_betrag ELSE 0 END) as ist
    FROM zahlungen
    $where_sql
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>Zahlungen - Arakawa Verwaltung</title>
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
        
        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .filter-section select {
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            min-width: 200px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #7f8c8d;
            font-size: 12px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .zahlung-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            display: grid;
            grid-template-columns: 150px 1fr 150px 120px;
            gap: 20px;
            align-items: center;
        }
        
        .zahlung-card.bezahlt {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            border-left: 4px solid #28a745;
        }
        
        .zahlung-card.offen {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
            border-left: 4px solid #ffc107;
        }
        
        .zahlung-card.ueberfaellig {
            background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
            border-left: 4px solid #dc3545;
        }
        
        .monat-info {
            font-weight: bold;
            font-size: 16px;
        }
        
        .mieter-info {
            font-size: 14px;
        }
        
        .betrag-info {
            text-align: right;
            font-size: 18px;
            font-weight: bold;
        }
        
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.3s;
        }
        
        .btn:hover { transform: scale(1.05); }
        
        .btn-success { background: #28a745; color: white; }
        .btn-warning { background: #ffc107; color: #000; }
        .btn-danger { background: #dc3545; color: white; }
        
        .notiz-form {
            margin-top: 10px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            grid-column: 1 / -1;
        }
        
        .notiz-form input {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 13px;
        }
        
        .notiz-display {
            grid-column: 1 / -1;
            background: #f8f9fa;
            padding: 10px;
            border-radius: 5px;
            font-size: 13px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>💰 Zahlungen verwalten</h1>
    </div>
    
    <div class="nav">
        <a href="dashboard.php">📊 Dashboard</a>
        <a href="wohnungen.php">🏠 Wohnungen</a>
        <a href="mieter.php">👥 Mieter</a>
        <a href="zahlungen.php" class="active">💰 Zahlungen</a>
        <a href="messages.php">💬 Nachrichten</a>
        <a href="logout.php" style="margin-left: auto;">🚪 Logout</a>
    </div>
    
    <div class="container">
        <?= $message ?>
        
        <div class="filter-section">
            <strong>Filter:</strong>
            
            <form method="GET" style="display: flex; gap: 15px; align-items: center;">
                <select name="mieter" onchange="this.form.submit()">
                    <option value="0">Alle Mieter</option>
                    <?php while ($m = $alle_mieter->fetch_assoc()): ?>
                        <option value="<?= $m['id'] ?>" <?= $filter_mieter == $m['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['vorname'] . ' ' . $m['nachname']) ?> (<?= htmlspecialchars($m['wohnung_name']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
                
                <select name="status" onchange="this.form.submit()">
                    <option value="alle" <?= $filter_status == 'alle' ? 'selected' : '' ?>>Alle Status</option>
                    <option value="bezahlt" <?= $filter_status == 'bezahlt' ? 'selected' : '' ?>>✅ Bezahlt</option>
                    <option value="offen" <?= $filter_status == 'offen' ? 'selected' : '' ?>>⏳ Offen</option>
                    <option value="ueberfaellig" <?= $filter_status == 'ueberfaellig' ? 'selected' : '' ?>>🔴 Überfällig</option>
                </select>
                
                <?php if ($filter_mieter > 0 || $filter_status != 'alle'): ?>
                    <a href="zahlungen.php" style="color: #dc3545; text-decoration: none; font-weight: bold;">❌ Filter zurücksetzen</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <h3>Gesamt</h3>
                <div class="number"><?= $stats['gesamt'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>✅ Bezahlt</h3>
                <div class="number" style="color: #28a745;"><?= $stats['bezahlt'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>⏳ Offen</h3>
                <div class="number" style="color: #ffc107;"><?= $stats['gesamt'] - $stats['bezahlt'] - $stats['ueberfaellig'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>🔴 Überfällig</h3>
                <div class="number" style="color: #dc3545;"><?= $stats['ueberfaellig'] ?></div>
            </div>
            
            <div class="stat-card">
                <h3>💵 Einnahmen</h3>
                <div class="number" style="color: #28a745;"><?= number_format($stats['ist'], 0, ',', '.') ?>€</div>
                <small style="color: #7f8c8d;">von <?= number_format($stats['soll'], 0, ',', '.') ?>€</small>
            </div>
        </div>
        
        <h2 style="margin-bottom: 20px;">📋 Alle Zahlungen (<?= $zahlungen->num_rows ?>)</h2>
        
        <?php if ($zahlungen->num_rows == 0): ?>
            <div style="text-align: center; padding: 60px 20px; background: white; border-radius: 15px;">
                <div style="font-size: 48px; margin-bottom: 20px;">💰</div>
                <h3 style="color: #7f8c8d; margin-bottom: 10px;">Keine Zahlungen gefunden</h3>
                <p style="color: #95a5a6;">Lege Mieter an, um Zahlungen zu erstellen!</p>
            </div>
        <?php endif; ?>
        
        <?php 
        $current_mieter = null;
        while ($z = $zahlungen->fetch_assoc()): 
            $mieter_name = $z['vorname'] . ' ' . $z['nachname'];
            
            // Mieter-Überschrift
            if ($current_mieter != $mieter_name) {
                if ($current_mieter !== null) {
                    echo '<div style="margin-bottom: 30px;"></div>';
                }
                echo '<h3 style="margin: 30px 0 15px 0; color: #2c3e50;">👤 ' . htmlspecialchars($mieter_name) . ' - ' . htmlspecialchars($z['wohnung_name']) . '</h3>';
                $current_mieter = $mieter_name;
            }
        ?>
            <div class="zahlung-card <?= $z['status_text'] ?>">
                <div class="monat-info">
                    📅 <?= htmlspecialchars($z['monat_name']) ?>
                </div>
                
                <div class="mieter-info">
                    <div><strong>Fällig:</strong> <?= date('d.m.Y', strtotime($z['faellig_am'])) ?></div>
                    <?php if ($z['bezahlt']): ?>
                        <div style="color: #28a745;">
                            <strong>Bezahlt:</strong> <?= date('d.m.Y H:i', strtotime($z['bezahlt_am'])) ?>
                        </div>
                    <?php elseif ($z['status_text'] == 'ueberfaellig'): ?>
                        <div style="color: #dc3545;">
                            <strong>⚠️ Überfällig seit:</strong> <?= date('d.m.Y', strtotime($z['faellig_am'])) ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="betrag-info">
                    <?= number_format($z['gesamt_betrag'], 2, ',', '.') ?>€
                    <div style="font-size: 12px; color: #666; font-weight: normal;">
                        (<?= number_format($z['miete_betrag'], 0, ',', '.') ?>€ + <?= number_format($z['nebenkosten_betrag'], 2, ',', '.') ?>€)
                    </div>
                </div>
                
                <div>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="zahlung_id" value="<?= $z['id'] ?>">
                        <input type="hidden" name="current_status" value="<?= $z['bezahlt'] ?>">
                        <?php if ($z['bezahlt']): ?>
                            <button type="submit" name="toggle_payment" class="btn btn-warning" 
                                    onclick="return confirm('Wirklich rückgängig machen?')">
                                ↩️ Rückgängig
                            </button>
                        <?php else: ?>
                            <button type="submit" name="toggle_payment" class="btn btn-success">
                                ✅ Bezahlt
                            </button>
                        <?php endif; ?>
                    </form>
                </div>
                
                <?php if ($z['notiz']): ?>
                    <div class="notiz-display">
                        📝 <strong>Notiz:</strong> <?= htmlspecialchars($z['notiz']) ?>
                    </div>
                <?php endif; ?>
                
                <div class="notiz-form">
                    <form method="POST" style="display: flex; gap: 10px;">
                        <input type="hidden" name="zahlung_id" value="<?= $z['id'] ?>">
                        <input type="text" name="notiz" placeholder="Notiz hinzufügen (z.B. 'Bar bezahlt', 'Überweisung')" 
                               value="<?= htmlspecialchars($z['notiz'] ?? '') ?>">
                        <button type="submit" name="save_notiz" class="btn btn-success">💾 Speichern</button>
                    </form>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</body>
</html>
