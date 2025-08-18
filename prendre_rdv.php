<?php
// On récupère l'ID du créneau depuis l'URL
$creneau_id = $_GET['id'] ?? null;

if (!$creneau_id) {
    die('Erreur : aucun créneau n\'a été sélectionné.');
}

// Configuration de la connexion à la base de données
$host = 'sql109.infinityfree.com';
$db = 'if0_39493730_agenda';
$user = 'if0_39493730';
$pass = 'RWQJAXZbMNDQ36';
$charset = 'utf8mb4';
$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

// On récupère les détails du créneau pour les afficher
$stmt = $pdo->prepare('
    SELECT c.date, c.heure_debut, c.heure_fin
    FROM creneaux c
    WHERE c.id = ?
');
$stmt->execute([$creneau_id]);
$creneau = $stmt->fetch();

if (!$creneau) {
    die('Créneau non trouvé.');
}

// On récupère la liste des services disponibles
$stmt_services = $pdo->query('SELECT id, nom FROM services ORDER BY nom');
$services = $stmt_services->fetchAll();

$date_formatee = htmlspecialchars(date('d/m/Y', strtotime($creneau['date'])));
$heure_debut_formatee = htmlspecialchars(substr($creneau['heure_debut'], 0, 5));
$heure_fin_formatee = htmlspecialchars(substr($creneau['heure_fin'], 0, 5));

// Traitement du formulaire lorsque le client soumet la page
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'] ?? '';
    $adresse = $_POST['adresse'] ?? '';
    $telephone = $_POST['telephone'] ?? '';
    $message = $_POST['message'] ?? '';
    $service_id = $_POST['service'] ?? null;

    if (!empty($nom) && !empty($adresse) && !empty($telephone) && !empty($service_id)) {
        try {
            // Insérer le client s'il n'existe pas
            $stmt_client = $pdo->prepare('INSERT INTO clients (nom, adresse, telephone) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE nom = VALUES(nom), adresse = VALUES(adresse), telephone = VALUES(telephone)');
            $stmt_client->execute([$nom, $adresse, $telephone]);
            $client_id = $pdo->lastInsertId();
            if ($client_id == 0) {
                 // Si c'est une mise à jour, on récupère l'ID existant
                 $stmt_get_client_id = $pdo->prepare('SELECT id FROM clients WHERE telephone = ?');
                 $stmt_get_client_id->execute([$telephone]);
                 $client_id = $stmt_get_client_id->fetchColumn();
            }

            // Créer le rendez-vous complet dans la table `rdv`
            $stmt_rdv = $pdo->prepare('INSERT INTO rdv (date, heure, titre, description, telephone, ville, statut, client_id, creneau_id, service_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt_rdv->execute([
                $creneau['date'],
                substr($creneau['heure_debut'], 0, 5),
                $nom,
                $message,
                $telephone,
                $adresse,
                'À confirmer',
                $client_id,
                $creneau_id,
                $service_id
            ]);

            $rdv_id = $pdo->lastInsertId();

            // Mettre à jour le créneau pour le marquer comme non disponible et le lier au rendez-vous
            $stmt_update_creneau = $pdo->prepare('UPDATE creneaux SET disponible = 0, rdv_id = ? WHERE id = ?');
            $stmt_update_creneau->execute([$rdv_id, $creneau_id]);

            // Redirection vers une page de confirmation
            header('Location: confirmation.php?rdv_id=' . $rdv_id);
            exit;
        } catch (\PDOException $e) {
            die('Erreur lors de la prise de rendez-vous : ' . $e->getMessage());
        }
    } else {
        $error_message = 'Veuillez remplir tous les champs obligatoires (Nom, Adresse, Téléphone et Service).';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Prendre un rendez-vous</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #648DF5;
            --secondary-color: #2ecc71;
            --background-color: #f0f4f8;
            --card-background: #ffffff;
            --text-color: #333;
            --shadow-color: rgba(0, 0, 0, 0.1);
            --border-color: #e0e6ed;
        }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--background-color);
            color: var(--text-color);
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .container {
            width: 100%;
            max-width: 500px;
            background: var(--card-background);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px var(--shadow-color);
            text-align: center;
        }
        h1 {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 20px;
        }
        .creneau-details {
            background: var(--background-color);
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            border: 1px solid var(--border-color);
            text-align: left;
        }
        .creneau-details p {
            margin: 5px 0;
        }
        .creneau-details strong {
            color: var(--primary-color);
        }
        form {
            text-align: left;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--primary-color);
        }
        .form-group input, .form-group textarea, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            box-sizing: border-box;
            font-size: 1em;
            transition: border-color 0.3s;
        }
        .form-group input:focus, .form-group textarea:focus, .form-group select:focus {
            outline: none;
            border-color: var(--primary-color);
        }
        button {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 8px;
            background: var(--secondary-color);
            color: #fff;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background: #27ae60;
        }
        .error {
            color: #e74c3c;
            text-align: center;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Prendre un rendez-vous</h1>
        <div class="creneau-details">
            <p><strong>Date :</strong> <?php echo $date_formatee; ?></p>
            <p><strong>Heure :</strong> de <?php echo $heure_debut_formatee; ?> à <?php echo $heure_fin_formatee; ?></p>
        </div>

        <?php if (isset($error_message)): ?>
            <p class="error"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <form action="prendre_rdv.php?id=<?php echo htmlspecialchars($creneau_id); ?>" method="post">
            <div class="form-group">
                <label for="nom">Votre nom complet :</label>
                <input type="text" id="nom" name="nom" required>
            </div>
            <div class="form-group">
                <label for="adresse">Votre adresse (Ville) :</label>
                <input type="text" id="adresse" name="adresse" required>
            </div>
            <div class="form-group">
                <label for="telephone">Votre numéro de téléphone :</label>
                <input type="tel" id="telephone" name="telephone" required>
            </div>
            <div class="form-group">
                <label for="service">Service souhaité :</label>
                <select id="service" name="service" required>
                    <option value="">-- Sélectionnez un service --</option>
                    <?php foreach ($services as $service): ?>
                        <option value="<?php echo htmlspecialchars($service['id']); ?>"><?php echo htmlspecialchars($service['nom']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="message">Votre message (optionnel) :</label>
                <textarea id="message" name="message" rows="4"></textarea>
            </div>
            <button type="submit">Confirmer le rendez-vous</button>
        </form>
    </div>
</body>
</html>