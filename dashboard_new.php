<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: index.php');
    exit;
}

$mysqli = new mysqli('localhost', 'telebot_user', 'astral66', 'telebot_db');
$mysqli->set_charset('utf8mb4');

// Statistiken holen
$stats = [
    'wohnungen_gesamt' => $mysqli->query("SELECT COUNT(*) as c FROM wohnungen")->fetch_assoc()['c'] ?? 0,
    'wohnungen_vermietet' => $mysqli->query("SELECT COUNT(*) as c FROM wohnungen WHERE status='vermietet'")->fetch_assoc()['c'] ?? 0,
    'wohnungen_frei' => $mysqli->query("SELECT COUNT(*) as c FROM wohnungen WHERE status='frei'")->fetch_assoc()['c'] ?? 0,
    'mieter_aktiv' => $mysqli->query("SELECT COUNT(*) as c FROM mieter WHERE status='aktiv'")->fetch_assoc()['c'] ?? 0,
    'mieter_gesamt' => $mysqli->query("SELECT COUNT(*) as c FROM mieter")->fetch_assoc()['c'] ?? 0,
];

// Aktueller Monat
$aktueller_monat = date('Y-m');
$zahlungen_monat = $mysqli->query("SELECT 
    COUNT(*) as gesamt,
    SUM(bezahlt) as bezahlt,
    SUM(gesamt_betrag) as soll,
    SUM(CASE WHEN bezahlt=1 THEN gesamt_betrag ELSE 0 END) as ist
    FROM zahlungen 
    WHERE DATE_FORMAT(monat, '%Y-%m') = '$aktueller_monat'
")->fetch_assoc();

if (!$zahlungen_monat) {
    $zahlungen_monat = ['gesamt' => 0, 'bezahlt' => 0, 'soll' => 0, 'ist' => 0];
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Arakawa Verwaltung</title>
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
        
        .header h1 {
            font-size: 32px;
            margin-bottom: 5px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .nav {
            background: #2c3e50;
            padding: 0;
            display: flex;
            gap: 0;
            flex-wrap: wrap;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .nav a {
            color: white;
            text-decoration: none;
            padding: 15px 25px;
            transition: all 0.3s;
            border-bottom: 3px solid transparent;
        }
        
        .nav a:hover { 
            background: #34495e;
            border-bottom-color: #3498db;
        }
        
        .nav a.active { 
            background: #34495e;
            border-bottom-color: #3498db;
        }
        
        .container {
            max-width: 1400px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid #3498db;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .stat-card h3 {
            color: #7f8c8d;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
        }
        
        .stat-card .number {
            font-size: 42px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 10px;
        }
        
        .stat-card .sub {
            color: #95a5a6;
            font-size: 14px;
            margin-top: 10px;
        }
        
        .section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }
        
        .section h2 {
            margin-bottom: 25px;
            color: #2c3e50;
            font-size: 24px;
            border-bottom: 3px solid #3498db;
            padding-bottom: 15px;
            display: inline-block;
        }
        
        .quickstart-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .quickstart-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            text-decoration: none;
            transition: transform 0.3s;
            display: block;
        }
        
        .quickstart-card:hover {
            transform: translateY(-5px);
        }
        
        .quickstart-card h3 {
            font-size: 20px;
            margin-bottom: 10px;
        }
        
        .quickstart-card p {
            opacity: 0.9;
            font-size: 14px;
        }
        
        .warning-box {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 25px;
        }
        
        .warning-box h2 {
            color: white;
            border: none;
            margin-bottom: 15px;
        }
        
        .btn {
            background: white;
            color: #f5576c;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
            font-weight: bold;
            margin-top: 15px;
            transition: transform 0.3s;
        }
        
        .btn:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏠 ARAKAWA RESIDENCE</h1>
        <p>Professionelles Verwaltungs-Dashboard</p>
    </div>
    
    <div class="nav">
        <a href="dashboard_new.php" class="active">📊 Dashboard</a>
        <a href="wohnungen.php">🏠 Wohnungen</a>
        <a href="mieter.php">👥 Mieter</a>
        <a href="zahlungen.php">💰 Zahlungen</a>
        <a href="admin/dashboard.php">🤖 Bot-System (Alt)</a>
        <a href="logout.php" style="margin-left: auto;">🚪 Logout</a>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>🏠 WOHNUNGEN</h3>
                <div class="number"><?= $stats['wohnungen_gesamt'] ?></div>
                <div class="sub">
                    <strong>Vermietet:</strong> <?= $stats['wohnungen_vermietet'] ?> | 
                    <strong>Frei:</strong> <?= $stats['wohnungen_frei'] ?>
                </div>
            </div>
            
            <div class="stat-card">
                <h3>👥 MIETER</h3>
                <div class="number"><?= $stats['mieter_aktiv'] ?></div>
                <div class="sub">Aktiv von <?= $stats['mieter_gesamt'] ?> Gesamt</div>
            </div>
            
            <div class="stat-card">
                <h3>💰 ZAHLUNGEN (<?= date('M Y') ?>)</h3>
                <div class="number"><?= $zahlungen_monat['bezahlt'] ?>/<?= $zahlungen_monat['gesamt'] ?></div>
                <div class="sub">
                    <?php if ($zahlungen_monat['gesamt'] > 0): ?>
                        <?= round(($zahlungen_monat['bezahlt'] / $zahlungen_monat['gesamt']) * 100) ?>% bezahlt
                    <?php else: ?>
                        Keine Zahlungen
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="stat-card">
                <h3>💵 EINNAHMEN (<?= date('M Y') ?>)</h3>
                <div class="number"><?= number_format($zahlungen_monat['ist'], 0, ',', '.') ?>€</div>
                <div class="sub">von <?= number_format($zahlungen_monat['soll'], 0, ',', '.') ?>€ Soll</div>
            </div>
        </div>
        
        <?php if ($stats['wohnungen_gesamt'] == 0): ?>
        <div class="warning-box">
            <h2>⚠️ Keine Wohnungen vorhanden</h2>
            <p>Bitte lege zuerst Wohnungen an, bevor du Mieter hinzufügen kannst.</p>
            <a href="wohnungen.php" class="btn">
                ➕ Erste Wohnung anlegen
            </a>
        </div>
        <?php else: ?>
        <div class="section">
            <h2>🚀 Schnellzugriff</h2>
            
            <div class="quickstart-grid">
                <a href="wohnungen.php" class="quickstart-card">
                    <h3>🏠 Wohnungen</h3>
                    <p>Objekte verwalten, Status ändern, Details bearbeiten</p>
                </a>
                
                <a href="mieter.php" class="quickstart-card">
                    <h3>👥 Mieter</h3>
                    <p>Mieter anlegen, Verträge verwalten, Kontaktdaten</p>
                </a>
                
                <a href="zahlungen.php" class="quickstart-card">
                    <h3>💰 Zahlungen</h3>
                    <p>Mieten abhaken, Übersicht, Zahlungshistorie</p>
                </a>
                
                <a href="admin/dashboard.php" class="quickstart-card">
                    <h3>🤖 Bot-System</h3>
                    <p>Telegram-Bot, Leads, Nachrichten, Broadcast</p>
                </a>
            </div>
        </div>
        <?php endif; ?>
        
        <div class="section">
            <h2>📖 Erste Schritte</h2>
            <ol style="line-height: 2.5; font-size: 16px; color: #2c3e50;">
                <li>📝 <strong><a href="wohnungen.php" style="color: #3498db;">Wohnungen anlegen</a></strong> - Erstelle deine Objekte mit allen Details</li>
                <li>👤 <strong><a href="mieter.php" style="color: #3498db;">Mieter hinzufügen</a></strong> - System erstellt automatisch 12 Zahlungen</li>
                <li>✅ <strong><a href="zahlungen.php" style="color: #3498db;">Zahlungen abhaken</a></strong> - Einfaches Checklisten-System</li>
                <li>🤖 <strong><a href="admin/dashboard.php" style="color: #3498db;">Bot konfigurieren</a></strong> - Für automatische Lead-Generierung</li>
            </ol>
        </div>
    </div>
</body>
</html>
