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
    'wohnungen_gesamt' => $mysqli->query("SELECT COUNT(*) as c FROM wohnungen")->fetch_assoc()['c'],
    'wohnungen_vermietet' => $mysqli->query("SELECT COUNT(*) as c FROM wohnungen WHERE status='vermietet'")->fetch_assoc()['c'],
    'wohnungen_frei' => $mysqli->query("SELECT COUNT(*) as c FROM wohnungen WHERE status='frei'")->fetch_assoc()['c'],
    'mieter_aktiv' => $mysqli->query("SELECT COUNT(*) as c FROM mieter WHERE status='aktiv'")->fetch_assoc()['c'],
    'mieter_gesamt' => $mysqli->query("SELECT COUNT(*) as c FROM mieter")->fetch_assoc()['c'],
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

?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Arakawa Verwaltung</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }
        
        .nav {
            background: #2c3e50;
            padding: 15px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .nav a {
            color: white;
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .nav a:hover { background: #34495e; }
        .nav a.active { background: #3498db; }
        
        .container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-card .number {
            font-size: 36px;
            font-weight: bold;
            color: #2c3e50;
        }
        
        .stat-card .sub {
            color: #95a5a6;
            font-size: 14px;
            margin-top: 5px;
        }
        
        .section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .section h2 {
            margin-bottom: 20px;
            color: #2c3e50;
            border-bottom: 2px solid #3498db;
            padding-bottom: 10px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge-bezahlt { background: #d4edda; color: #155724; }
        .badge-offen { background: #fff3cd; color: #856404; }
        .badge-ueberfaellig { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🏠 ARAKAWA RESIDENCE</h1>
        <p>Verwaltungs-Dashboard</p>
    </div>
    
    <div class="nav">
        <a href="dashboard.php" class="active">📊 Dashboard</a>
        <a href="wohnungen.php">🏠 Wohnungen</a>
        <a href="mieter.php">👥 Mieter</a>
        <a href="zahlungen.php">💰 Zahlungen</a>
        <a href="bot/bot_leads.php">🤖 Bot-System</a>
        <a href="logout.php">🚪 Logout</a>
    </div>
    
    <div class="container">
        <div class="stats-grid">
            <div class="stat-card">
                <h3>🏠 WOHNUNGEN</h3>
                <div class="number"><?= $stats['wohnungen_gesamt'] ?></div>
                <div class="sub">
                    Vermietet: <?= $stats['wohnungen_vermietet'] ?> | 
                    Frei: <?= $stats['wohnungen_frei'] ?>
                </div>
            </div>
            
            <div class="stat-card">
                <h3>👥 MIETER</h3>
                <div class="number"><?= $stats['mieter_aktiv'] ?></div>
                <div class="sub">Aktiv von <?= $stats['mieter_gesamt'] ?> Gesamt</div>
            </div>
            
            <div class="stat-card">
                <h3>💰 ZAHLUNGEN (<?= date('M Y') ?>)</h3>
                <div class="number"><?= $zahlungen_monat['bezahlt'] ?? 0 ?>/<?= $zahlungen_monat['gesamt'] ?? 0 ?></div>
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
                <div class="number"><?= number_format($zahlungen_monat['ist'] ?? 0, 0, ',', '.') ?>€</div>
                <div class="sub">von <?= number_format($zahlungen_monat['soll'] ?? 0, 0, ',', '.') ?>€ Soll</div>
            </div>
        </div>
        
        <div class="section">
            <h2>🚀 Schnellstart</h2>
            <p>Willkommen im Arakawa Verwaltungs-Dashboard!</p>
            <br>
            <p><strong>Erste Schritte:</strong></p>
            <ol style="line-height: 2;">
                <li>📝 <a href="wohnungen.php">Wohnungen anlegen</a></li>
                <li>👤 <a href="mieter.php">Mieter hinzufügen</a> (erstellt automatisch 12 Zahlungen)</li>
                <li>✅ <a href="zahlungen.php">Zahlungen abhaken</a></li>
                <li>🤖 <a href="bot/bot_leads.php">Bot konfigurieren</a> für Lead-Generierung</li>
            </ol>
        </div>
        
        <?php if ($stats['wohnungen_gesamt'] == 0): ?>
        <div class="section" style="background: #fff3cd; border-left: 4px solid #ffc107;">
            <h2>⚠️ Keine Wohnungen vorhanden</h2>
            <p>Bitte lege zuerst Wohnungen an, bevor du Mieter hinzufügen kannst.</p>
            <br>
            <a href="wohnungen.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;">
                ➕ Erste Wohnung anlegen
            </a>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
