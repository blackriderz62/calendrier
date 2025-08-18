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

session_start();
$hashed_password = '$2y$10$dSV1d7K3K4ThIOHMno2kK.x09AS9sQtMghuWxp8lIOM0uZsFlBOcK';
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    echo 'Accès refusé.';
    exit;
}

function getClients($pdo) {
    $stmt = $pdo->query('SELECT id, nom FROM clients ORDER BY nom');
    return $stmt->fetchAll();
}
function getClientHistory($pdo, $clientId) {
    $stmt = $pdo->prepare('SELECT * FROM rdv WHERE client_id = ? ORDER BY date DESC, heure DESC');
    $stmt->execute([$clientId]);
    return $stmt->fetchAll();
}
function getClientDetails($pdo, $clientId) {
    $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
    $stmt->execute([$clientId]);
    return $stmt->fetch();
}

$clients = getClients($pdo);
$selectedClient = null;
$clientHistory = [];
if (isset($_GET['client_id']) && is_numeric($_GET['client_id'])) {
    $selectedClient = getClientDetails($pdo, (int)$_GET['client_id']);
    if ($selectedClient) {
        $clientHistory = getClientHistory($pdo, $selectedClient['id']);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Fiches clients</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6fa; margin: 0; padding: 0; }
        .container { max-width: 900px; margin: 30px auto; background: #fff; border-radius: 10px; box-shadow: 0 2px 8px #0001; padding: 20px; }
        h1, h2 { text-align: center; color: #4a90e2; }
        nav { background: #4a90e2; padding: 12px 0; text-align: center; margin-bottom: 20px; }
        nav a { color: white; margin: 0 15px; text-decoration: none; font-weight: bold; }
        .client-select { text-align: center; margin-bottom: 20px; }
        .client-details { border: 1px solid #cfd8dc; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .client-details p { margin: 0 0 5px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #cfd8dc; text-align: left; }
        th { background: #eaf0f6; }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="container">
    <h1>Fiches clients</h1>

    <div class="client-select">
        <form method="get">
            <label for="client_id">Sélectionner un client :</label>
            <select name="client_id" id="client_id">
                <option value="">-- Choisir un client --</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?php echo $client['id']; ?>" <?php echo $selectedClient && $selectedClient['id'] == $client['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($client['nom']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Afficher</button>
        </form>
    </div>

    <?php if ($selectedClient): ?>
        <h2>Fiche de <?php echo htmlspecialchars($selectedClient['nom']); ?></h2>
        <div class="client-details">
            <p><b>Téléphone :</b> <?php echo htmlspecialchars($selectedClient['telephone']); ?></p>
            <p><b>Email :</b> <?php echo htmlspecialchars($selectedClient['email']); ?></p>
        </div>
        
        <h3>Historique des rendez-vous (<?php echo count($clientHistory); ?>)</h3>
        <?php if ($clientHistory): ?>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Heure</th>
                    <th>Service</th>
                    <th>Statut</th>
                    <th>Prix</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clientHistory as $rdv): ?>
                <tr>
                    <td><?php echo htmlspecialchars($rdv['date']); ?></td>
                    <td><?php echo htmlspecialchars($rdv['heure']); ?></td>
                    <td><?php echo htmlspecialchars($rdv['titre']); ?></td>
                    <td><?php echo htmlspecialchars($rdv['statut']); ?></td>
                    <td><?php echo htmlspecialchars($rdv['prix']); ?> €</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
            <p>Aucun rendez-vous trouvé pour ce client.</p>
        <?php endif; ?>

    <?php else: ?>
        <p style="text-align:center;">Sélectionnez un client pour afficher sa fiche.</p>
    <?php endif; ?>
</div>
</body>
</html>