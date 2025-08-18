<?php
session_start();

// Connexion base de données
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

// Flash message
$message = '';
if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// Ajout / modification / suppression
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $id = isset($_POST['id']) ? (int)$_POST['id'] : null;

    if (isset($_POST['delete']) && $id) {
        $stmt = $pdo->prepare("DELETE FROM clients WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash_message'] = "❌ Client supprimé avec succès.";
    } elseif ($nom) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE clients SET nom=?, adresse=?, email=?, telephone=? WHERE id=?");
            $stmt->execute([$nom, $adresse, $email, $telephone, $id]);
            $_SESSION['flash_message'] = "✅ Client modifié avec succès.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO clients (nom, adresse, email, telephone) VALUES (?, ?, ?, ?)");
            $stmt->execute([$nom, $adresse, $email, $telephone]);
            $_SESSION['flash_message'] = "🎉 Client ajouté avec succès.";
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit;
}

// Récupération du client si ID fourni
$client = null;
$rdvs = [];
$totalPrix = 0;
if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->execute([$id]);
    $client = $stmt->fetch();

    if ($client) {
        $stmt = $pdo->prepare("SELECT * FROM rdv WHERE client_id = ? ORDER BY date, heure");
        $stmt->execute([$id]);
        $rdvs = $stmt->fetchAll();

        foreach ($rdvs as $r) {
            $totalPrix += (float)$r['prix'];
        }
    }
} else {
    // Récupération de tous les clients
    $stmt = $pdo->query("SELECT * FROM clients ORDER BY nom");
    $clients = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📋 Gestion des clients</title>
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background: linear-gradient(to right, #6a0dad, #a66cff);
            padding: 20px;
            color: #fff;
        }
        nav {
            background: #5f0a87;
            padding: 14px 0;
            text-align: center;
            margin-bottom: 25px;
            border-radius: 10px;
            box-shadow: 0 0 15px #b47aff;
        }
        nav a {
            color: white;
            margin: 0 18px;
            text-decoration: none;
            font-weight: bold;
            font-size: 17px;
        }
        nav a:hover {
            text-shadow: 0 0 5px #fff;
        }
        .container {
            max-width: 950px;
            margin: auto;
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 16px;
            box-shadow: 0 0 25px #b47aff;
            color: #2e003e;
        }
        h2 {
            text-align: center;
            color: #7209b7;
        }
        form {
            margin-bottom: 25px;
        }
        input, textarea {
            width: 100%;
            padding: 10px;
            margin: 6px 0;
            border: 1px solid #c77dff;
            border-radius: 8px;
            background: #fff;
            font-size: 15px;
        }
        input:focus, textarea:focus {
            outline: none;
            border-color: #9d4edd;
            box-shadow: 0 0 5px #c77dff;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #faf0ff;
        }
        th, td {
            padding: 10px;
            border: 1px solid #d6b3f5;
            text-align: center;
        }
        th {
            background: #e0b3ff;
            color: #3b004f;
        }
        .actions {
            display: flex;
            gap: 6px;
            justify-content: center;
        }
        button {
            padding: 8px 14px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
            box-shadow: 0 0 10px #c77dff;
            transition: transform 0.1s ease;
        }
        button:hover {
            transform: scale(1.05);
        }
        .edit-btn {
            background-color: #a259ff;
            color: white;
        }
        .delete-btn {
            background-color: #f72585;
            color: white;
        }
        #submit-btn {
            background-color: #7209b7;
            color: white;
            width: 100%;
            margin-top: 10px;
        }
        a {
            color: #5f0a87;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        .back-btn {
            background-color: #5f0a87;
            color: white;
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
        }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<div class="container">
    <?php if ($message): ?>
        <div style="background:#e0ffe0;color:#2a6b2a;padding:12px;border-radius:6px;margin-bottom:20px;text-align:center;">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <?php if ($client): ?>
        <h2>👤 Fiche du client : <?= htmlspecialchars($client['nom']) ?></h2>
        <p><strong>🏡 Adresse :</strong> <?= nl2br(htmlspecialchars($client['adresse'])) ?></p>
        <p><strong>📧 Email :</strong> <?= htmlspecialchars($client['email']) ?></p>
        <p><strong>📞 Téléphone :</strong> <a href="tel:<?= htmlspecialchars($client['telephone']) ?>"><?= htmlspecialchars($client['telephone']) ?></a></p>

        <h3>📅 Historique des rendez-vous :</h3>
        <?php if ($rdvs): ?>
            <table>
                <tr>
                    <th>📆 Date</th>
                    <th>⏰ Heure</th>
                    <th>📝 Titre</th>
                    <th>📍 Ville</th>
                    <th>💰 Prix</th>
                </tr>
                <?php foreach ($rdvs as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['date']) ?></td>
                        <td><?= htmlspecialchars($r['heure']) ?></td>
                        <td><?= htmlspecialchars($r['titre']) ?></td>
                        <td><?= htmlspecialchars($r['ville']) ?></td>
                        <td><?= htmlspecialchars($r['prix']) ?> €</td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <p style="text-align:right;"><strong>💰 Total des rendez-vous :</strong> <?= number_format($totalPrix, 2, ',', ' ') ?> €</p>
        <?php else: ?>
            <p style="text-align:center;">⚠️ Aucun rendez-vous pour ce client.</p>
        <?php endif; ?>
        <a href="clients_gestion.php" class="back-btn">← Retour à la liste des clients</a>

    <?php else: ?>
        <h2>👤 Ajouter ou modifier un client</h2>
        <form method="post" id="client-form">
            <input type="hidden" name="id" id="id">
            <label>👤 Nom :<input type="text" name="nom" id="nom" required></label>
            <label>🏡 Adresse :<textarea name="adresse" id="adresse" rows="2"></textarea></label>
            <label>📧 Email :<input type="email" name="email" id="email"></label>
            <label>📞 Téléphone :<input type="text" name="telephone" id="telephone"></label>
            <button type="submit" id="submit-btn">💾 Enregistrer</button>
        </form>

        <h2>📋 Liste des clients</h2>
        <table>
            <tr>
                <th>👤 Nom</th>
                <th>📧 Email</th>
                <th>📞 Téléphone</th>
                <th>⚙️ Actions</th>
            </tr>
            <?php foreach ($clients as $c): ?>
                <tr>
                    <td><a href="?id=<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></a></td>
                    <td><?= htmlspecialchars($c['email']) ?></td>
                    <td><a href="tel:<?= htmlspecialchars($c['telephone']) ?>"><?= htmlspecialchars($c['telephone']) ?></a></td>
                    <td class="actions">
                        <button class="edit-btn" onclick='editClient(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, "UTF-8") ?>)'>✏️ Modifier</button>
                        <form method="post" onsubmit="return confirm('Supprimer ce client ?');" style="margin:0;">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="delete" value="1">
                            <button type="submit" class="delete-btn">🗑️ Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<script>
const submitButton = document.getElementById('submit-btn');
const clientForm = document.getElementById('client-form');
if (clientForm) {
    clientForm.addEventListener('submit', () => {
        submitButton.textContent = '💾 Enregistrer';
    });
}

function editClient(client) {
    document.getElementById('id').value = client.id;
    document.getElementById('nom').value = client.nom;
    document.getElementById('adresse').value = client.adresse;
    document.getElementById('email').value = client.email;
    document.getElementById('telephone').value = client.telephone;
    submitButton.textContent = '✏️ Modifier';
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

</body>
</html>