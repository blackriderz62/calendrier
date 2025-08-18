<?php
// --- Connexion PDO à MySQL (à personnaliser) ---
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
    die('Erreur connexion MySQL : ' . $e->getMessage());
}

// --- Logique de filtrage des créneaux ---
$where_clauses = ['c.disponible = TRUE'];
$params = [];
$selected_services = $_GET['services'] ?? [];

if (!empty($selected_services)) {
    $placeholders = implode(',', array_fill(0, count($selected_services), '?'));
    $where_clauses[] = 'cs.service_id IN (' . $placeholders . ')';
    $params = array_merge($params, $selected_services);
}

if (isset($_GET['date']) && !empty($_GET['date'])) {
    $where_clauses[] = 'c.date = ?';
    $params[] = $_GET['date'];
} elseif (isset($_GET['month']) && !empty($_GET['month'])) {
    $where_clauses[] = 'YEAR(c.date) = ? AND MONTH(c.date) = ?';
    $params[] = substr($_GET['month'], 0, 4);
    $params[] = substr($_GET['month'], 5, 2);
} else {
    $where_clauses[] = 'c.date >= CURDATE()';
}

$sql = 'SELECT 
            c.*, 
            GROUP_CONCAT(s.nom SEPARATOR ", ") AS services_noms
        FROM creneaux c 
        LEFT JOIN creneau_services cs ON c.id = cs.creneau_id
        LEFT JOIN services s ON cs.service_id = s.id
        WHERE ' . implode(' AND ', $where_clauses) . '
        GROUP BY c.id
        ORDER BY c.date, c.heure_debut';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$creneaux_dispo = $stmt->fetchAll();

// Récupérer tous les services disponibles pour le formulaire
$stmt_services = $pdo->query('SELECT * FROM services ORDER BY nom');
$services = $stmt_services->fetchAll();

// Regrouper les créneaux par date pour un affichage plus clair
$creneaux_par_date = [];
foreach ($creneaux_dispo as $creneau) {
    $creneaux_par_date[$creneau['date']][] = $creneau;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créneaux disponibles</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #648DF5;
            --secondary-color: #2ecc71;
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
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
        }
        .container {
            width: 100%;
            max-width: 900px;
        }
        h1 {
            text-align: center;
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 40px;
            font-size: 2.5em;
        }
        .month-title {
            text-align: center;
            color: red;
            font-size: 2em;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .filter-form {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
            padding: 20px;
            background: var(--card-background);
            border-radius: 12px;
            box-shadow: 0 4px 15px var(--shadow-color);
        }
        .filter-form label {
            font-weight: 600;
            color: var(--primary-color);
            align-self: center;
        }
        .filter-form input, .filter-form button, .services-group {
            padding: 10px 15px;
            border-radius: 8px;
            border: 1px solid #ddd;
            font-size: 1em;
            display: flex;
            align-items: center;
        }
        .filter-form button {
            background: var(--primary-color);
            color: #fff;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        .filter-form button:hover {
            background: #4a6fe0;
        }
        .services-group {
            border: 1px solid #ccc;
            padding: 10px;
            border-radius: 8px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-self: center;
        }
        .services-group label {
            font-weight: 400;
            cursor: pointer;
            margin-right: 5px;
        }
        .creneaux-jour {
            background: var(--card-background);
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px var(--shadow-color);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .creneaux-jour:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px var(--shadow-color);
        }
        h3 {
            color: var(--primary-color);
            font-size: 1.5em;
            border-bottom: 2px solid #e1e8f0;
            padding-bottom: 10px;
            margin-top: 0;
            margin-bottom: 20px;
        }
        ul {
            list-style: none;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        li {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            background: #eaf0f6;
            border-radius: 8px;
            padding: 15px;
            transition: background 0.3s ease;
        }
        li:hover {
            background: #dce5ec;
        }
        .creneau-horaire {
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 5px;
        }
        .creneau-services {
            font-size: 0.9em;
            color: #666;
            text-align: center;
            margin-bottom: 10px;
        }
        .rdv-link {
            padding: 10px 20px;
            background: var(--secondary-color);
            color: #fff;
            text-decoration: none;
            border-radius: 6px;
            font-weight: 600;
            transition: background 0.3s ease;
        }
        .rdv-link:hover {
            background: #27ae60;
        }
        .no-creneaux {
            text-align: center;
            font-size: 1.2em;
            color: #777;
            padding: 50px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Créneaux disponibles</h1>
        
        <?php
        // Initialise la variable du nom du mois
        $monthName = '';
        $selectedMonth = $_GET['month'] ?? '';

        // Si un mois a été sélectionné, on récupère son nom en français
        if (!empty($selectedMonth)) {
            // Définit la locale en français pour les noms de mois
            setlocale(LC_TIME, 'fr_FR.UTF-8', 'fra');
            // Crée une date à partir de la valeur du champ "month"
            $monthTimestamp = strtotime($selectedMonth . '-01');
            // Formate le nom du mois et l'année (ex: "juillet 2025")
            $monthName = strftime('%B %Y', $monthTimestamp);
            // Met la première lettre en majuscule
            $monthName = ucfirst($monthName);
        }
        ?>

        <?php if (!empty($monthName)): ?>
            <div class="month-title"><?php echo htmlspecialchars($monthName); ?></div>
        <?php endif; ?>
        
        <form action="" method="get" class="filter-form">
            <label for="date">Filtrer par jour :</label>
            <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>">
            
            <label for="month">Filtrer par mois :</label>
            <input type="month" id="month" name="month" value="<?php echo htmlspecialchars($_GET['month'] ?? ''); ?>">
            
            <div class="services-group">
                <label>Services :</label>
                <?php foreach ($services as $service): ?>
                    <div>
                        <input type="checkbox" id="service-<?php echo htmlspecialchars($service['id']); ?>" name="services[]" value="<?php echo htmlspecialchars($service['id']); ?>"
                        <?php if (in_array($service['id'], $selected_services)) echo 'checked'; ?>>
                        <label for="service-<?php echo htmlspecialchars($service['id']); ?>"><?php echo htmlspecialchars($service['nom']); ?></label>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="submit">Rechercher</button>
            <button type="button" onclick="window.location.href='creneau_dispo.php'">Réinitialiser</button>
        </form>

        <?php if (!empty($creneaux_par_date)): ?>
            <?php foreach ($creneaux_par_date as $date => $creneaux): ?>
                <div class="creneaux-jour">
                    <h3>Le <?php echo htmlspecialchars(date('d/m/Y', strtotime($date))); ?></h3>
                    <ul>
                        <?php foreach ($creneaux as $creneau): ?>
                            <li>
                                <span class="creneau-horaire">De <?php echo htmlspecialchars(substr($creneau['heure_debut'], 0, 5)); ?> à <?php echo htmlspecialchars(substr($creneau['heure_fin'], 0, 5)); ?></span>
                                <span class="creneau-services"><?php echo htmlspecialchars($creneau['services_noms'] ?? 'Aucun service spécifié'); ?></span>
                                <a href="prendre_rdv.php?id=<?php echo htmlspecialchars($creneau['id']); ?>" class="rdv-link">Prendre rendez-vous</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-creneaux">Il n'y a aucun créneau de disponible pour la sélection. Veuillez choisir d'autres options.</p>
        <?php endif; ?>
    </div>
</body>
</html>