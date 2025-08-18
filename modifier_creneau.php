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

// Vérifier si un ID de créneau est fourni
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('ID de créneau manquant.');
}

$creneau_id = (int)$_GET['id'];

// Récupérer les données du créneau à modifier
$stmt = $pdo->prepare('SELECT * FROM creneaux WHERE id = ?');
$stmt->execute([$creneau_id]);
$creneau = $stmt->fetch();

if (!$creneau) {
    die('Créneau non trouvé.');
}

// Récupérer la liste de tous les services
$stmt_services = $pdo->query('SELECT * FROM services ORDER BY nom');
$services = $stmt_services->fetchAll();

// Récupérer les services déjà liés à ce créneau
$stmt_creneau_services = $pdo->prepare('SELECT service_id FROM creneau_services WHERE creneau_id = ?');
$stmt_creneau_services->execute([$creneau_id]);
$selected_service_ids = $stmt_creneau_services->fetchAll(PDO::FETCH_COLUMN);

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_creneau'])) {
    $new_date = $_POST['date'];
    $new_heure_debut = $_POST['heure_debut'];
    $new_heure_fin = $_POST['heure_fin'];
    $new_selected_services = $_POST['services'] ?? [];

    // Mettre à jour le créneau dans la table `creneaux`
    $stmt_update_creneau = $pdo->prepare('UPDATE creneaux SET date = ?, heure_debut = ?, heure_fin = ? WHERE id = ?');
    $stmt_update_creneau->execute([$new_date, $new_heure_debut, $new_heure_fin, $creneau_id]);

    // Supprimer les anciens services liés
    $stmt_delete_services = $pdo->prepare('DELETE FROM creneau_services WHERE creneau_id = ?');
    $stmt_delete_services->execute([$creneau_id]);

    // Ajouter les nouveaux services liés
    if (!empty($new_selected_services)) {
        $stmt_insert_service = $pdo->prepare('INSERT INTO creneau_services (creneau_id, service_id) VALUES (?, ?)');
        foreach ($new_selected_services as $service_id) {
            $stmt_insert_service->execute([$creneau_id, $service_id]);
        }
    }
    
    header('Location: administration.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier le créneau</title>
    <style>
        body { font-family: Arial, sans-serif; background: #648DF5; color: #333; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { width: 400px; padding: 20px; background: #eaf0f6; border-radius: 10px; box-shadow: 0 2px 8px #0001; }
        h1 { text-align: center; color: #4a90e2; }
        form { display: flex; flex-direction: column; }
        label { margin-top: 10px; font-weight: bold; }
        input[type="date"], input[type="time"] { padding: 8px; margin-top: 5px; border-radius: 4px; border: 1px solid #ccc; box-sizing: border-box; }
        button { margin-top: 20px; padding: 10px; background: #4a90e2; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 1.1em; }
        .services-group { margin-bottom: 10px; }
        .services-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .services-group div { display: flex; align-items: center; }
        .services-group input[type="checkbox"] { width: auto; margin-right: 10px; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #4a90e2; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Modifier le créneau</h1>
        <form method="post">
            <input type="hidden" name="update_creneau" value="1">
            <label for="date">Date :</label>
            <input type="date" id="date" name="date" value="<?php echo htmlspecialchars($creneau['date']); ?>" required>
            
            <label for="heure_debut">Heure de début :</label>
            <input type="time" id="heure_debut" name="heure_debut" value="<?php echo htmlspecialchars($creneau['heure_debut']); ?>" required>
            
            <label for="heure_fin">Heure de fin :</label>
            <input type="time" id="heure_fin" name="heure_fin" value="<?php echo htmlspecialchars($creneau['heure_fin']); ?>" required>
            
            <div class="services-group">
                <label>Services disponibles :</label>
                <?php foreach ($services as $service): ?>
                    <div>
                        <input type="checkbox" id="service-<?php echo htmlspecialchars($service['id']); ?>" name="services[]" value="<?php echo htmlspecialchars($service['id']); ?>"
                        <?php if (in_array($service['id'], $selected_service_ids)) echo 'checked'; ?>>
                        <label for="service-<?php echo htmlspecialchars($service['id']); ?>"><?php echo htmlspecialchars($service['nom']); ?></label>
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="submit">Enregistrer les modifications</button>
        </form>
        <a href="administration.php" class="back-link">Retour à l'administration</a>
    </div>
</body>
</html>