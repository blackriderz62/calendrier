<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// --- Connexion PDO à MySQL ---
$host = 'sql109.infinityfree.com';
$db   = 'if0_39493730_agenda';
$user = 'if0_39493730';
$pass = 'RWQJAXZbMNDQ36';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (Exception $e) {
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}

// --- Récupération des créneaux pris ---
$stmt = $pdo->query('
    SELECT
        c.date,
        c.heure_debut,
        c.heure_fin,
        cl.nom,
        cl.telephone,
        cl.adresse,
        r.message,
        GROUP_CONCAT(s.nom SEPARATOR ", ") AS services_noms
    FROM creneaux c
    JOIN rdv r ON c.rdv_id = r.id
    JOIN clients cl ON r.client_id = cl.id
    LEFT JOIN creneau_services cs ON c.id = cs.creneau_id
    LEFT JOIN services s ON cs.service_id = s.id
    WHERE c.disponible = 0
    GROUP BY c.id
    ORDER BY c.date, c.heure_debut
');
$booked_creneaux = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - Agenda</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #648DF5;
            --secondary-color: #3b5998;
            --background-color: #f0f4f8;
            --card-background: #ffffff;
            --text-color: #333;
            --shadow-color: rgba(0, 0, 0, 0.1);
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--background-color);
            color: var(--text-color);
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .panel {
            background: var(--card-background);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px var(--shadow-color);
        }
        h1, h2 {
            text-align: center;
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 20px;
        }
        h1 { font-size: 2.5em; }
        h2 { font-size: 1.8em; }
        .booked-appointments {
            padding: 0;
            list-style: none;
        }
        .appointment-item {
            background: #eaf0f6;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 15px;
            border-left: 5px solid var(--primary-color);
        }
        .appointment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .appointment-date, .appointment-time {
            font-weight: 600;
            color: var(--primary-color);
        }
        .appointment-info {
            font-size: 0.9em;
            color: #666;
            margin: 5px 0;
        }
        .facebook-link {
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: 600;
        }
        .facebook-link:hover {
            text-decoration: underline;
        }
        .message-content {
            background: #fff;
            padding: 10px;
            border-radius: 5px;
            margin-top: 10px;
            border: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="panel">
            <h1>Bienvenue sur votre agenda</h1>
            <p style="text-align: center;">Gérez vos créneaux et consultez les rendez-vous en un coup d'œil.</p>
        </div>

        <div class="panel">
            <h2>Rendez-vous à venir 📆</h2>
            <ul class="booked-appointments">
                <?php if (!empty($booked_creneaux)): ?>
                    <?php foreach ($booked_creneaux as $creneau): ?>
                        <li class="appointment-item">
                            <div class="appointment-header">
                                <span class="appointment-date">🗓️ <?php echo htmlspecialchars(date('d/m/Y', strtotime($creneau['date']))); ?></span>
                                <span class="appointment-time">⏱️ <?php echo htmlspecialchars(substr($creneau['heure_debut'], 0, 5)) . ' - ' . htmlspecialchars(substr($creneau['heure_fin'], 0, 5)); ?></span>
                            </div>
                            <p class="appointment-info">
                                🧑 Client : <a href="https://www.facebook.com/search/top/?q=<?php echo urlencode($creneau['nom']); ?>" class="facebook-link" target="_blank"><?php echo htmlspecialchars($creneau['nom']); ?></a>
                            </p>
                            <p class="appointment-info">
                                📞 Téléphone : <?php echo htmlspecialchars($creneau['telephone']); ?>
                            </p>
                            <p class="appointment-info">
                                📍 Adresse : <?php echo htmlspecialchars($creneau['adresse']); ?>
                            </p>
                            <p class="appointment-info">
                                ✨ Services : <?php echo htmlspecialchars($creneau['services_noms'] ?? 'Non spécifié'); ?>
                            </p>
                            <?php if (!empty($creneau['message'])): ?>
                                <p class="appointment-info">
                                    💬 Message :
                                    <div class="message-content"><?php echo htmlspecialchars($creneau['message']); ?></div>
                                </p>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li style="text-align: center;">Aucun rendez-vous n'a encore été pris. 😌</li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</body>
</html>