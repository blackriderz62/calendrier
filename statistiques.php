<?php
// --- Connexion PDO à MySQL (à personnaliser) ---
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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

// --- GESTION DE LA CONNEXION SÉCURISÉE ---
// ATTENTION : Remplacez ce hash par celui que vous avez généré !
$hashed_password = '$2y$10$dSV1d7K3K4ThIOHMno2kK.x09AS9sQtMghuWxp8lIOM0uZsFlBOcK'; // VOTRE NOUVEL HASH
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    $error = '';
    if (isset($_POST['login_pw'])) {
        if (password_verify($_POST['login_pw'], $hashed_password)) {
            $_SESSION['auth'] = true;
            header('Location: ' . basename(__FILE__));
            exit;
        } else {
            $error = '<div style="color:red;text-align:center;">Mot de passe incorrect</div>';
        }
    }
    echo $error;
    echo '<div style="max-width:350px;margin:80px auto;padding:30px 24px;background:#fff;border-radius:10px;box-shadow:0 2px 8px #0001;text-align:center;">';
    echo '<h2>Connexion</h2>';
    echo '<form method="post">';
    echo '<input type="password" name="login_pw" placeholder="Mot de passe" style="width:90%;padding:8px 12px;margin-bottom:12px;border-radius:4px;border:1px solid #b0c4de;font-size:1.1em;" autofocus><br>';
    echo '<button type="submit" style="padding:8px 24px;background:#4a90e2;color:#fff;border:none;border-radius:4px;font-size:1.1em;">Se connecter</button>';
    echo '</form>';
    echo '</div>';
    exit;
}

// --- Récupération des paramètres de l'année ---
$annee = isset($_GET['annee']) ? (int)$_GET['annee'] : date('Y');

// --- Fonctions utilitaires ---
function getMoisNoms() {
    return [1=>'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
}

// --- GESTION DES STATISTIQUES ---

// Chiffre d'affaires par type de nettoyage
$stmt = $pdo->prepare('SELECT nettoyage, SUM(prix) as ca_total FROM rdv WHERE YEAR(date) = ? AND nettoyage IS NOT NULL AND nettoyage != "" AND prix IS NOT NULL GROUP BY nettoyage');
$stmt->execute([$annee]);
$caParType = $stmt->fetchAll();

// Nombre de rendez-vous par mois et Chiffre d'affaires par mois
$rdvParMois = [];
$caParMois = [];
$moisNoms = getMoisNoms();
for ($m = 1; $m <= 12; $m++) {
    $stmt = $pdo->prepare('SELECT COUNT(*) as nb_rdv, SUM(prix) as ca_total FROM rdv WHERE YEAR(date) = ? AND MONTH(date) = ?');
    $stmt->execute([$annee, $m]);
    $data = $stmt->fetch();
    $rdvParMois[] = (int)$data['nb_rdv'];
    $caParMois[] = $data['ca_total'] !== null ? (float)$data['ca_total'] : 0;
}

// Clients les plus fidèles (nombre de rendez-vous)
$stmt = $pdo->prepare('SELECT c.nom, COUNT(r.id) as nb_rdv FROM rdv r JOIN clients c ON r.client_id = c.id WHERE YEAR(r.date) = ? GROUP BY c.id ORDER BY nb_rdv DESC LIMIT 10');
$stmt->execute([$annee]);
$clientsFideles = $stmt->fetchAll();

// Chiffre d'affaires par client
$stmt = $pdo->prepare('SELECT c.nom, SUM(r.prix) as ca_total FROM rdv r JOIN clients c ON r.client_id = c.id WHERE YEAR(r.date) = ? AND r.prix IS NOT NULL GROUP BY c.id ORDER BY ca_total DESC LIMIT 10');
$stmt->execute([$annee]);
$caParClient = $stmt->fetchAll();

// Répartition géographique
$stmt = $pdo->prepare('SELECT ville, COUNT(*) as nb_rdv FROM rdv WHERE YEAR(date) = ? AND ville IS NOT NULL AND ville != "" GROUP BY ville ORDER BY nb_rdv DESC LIMIT 10');
$stmt->execute([$annee]);
$repartitionGeo = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Statistiques - Agenda</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: Arial, sans-serif; background: #f0f2f5; margin: 0; padding: 0; }
        .header-container { max-width: 1200px; margin: 0 auto; }
        .stats-container { max-width: 1200px; margin: 30px auto; background: #ffffff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 8px #0001; }
        h1, h2 { text-align: center; color: #4a90e2; }
        .chart-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(450px, 1fr)); gap: 20px; margin-top: 20px; }
        .chart-card { background: #f9fbfd; padding: 20px; border-radius: 8px; box-shadow: 0 1px 4px #0001; }
        .table-card { padding: 20px; border-radius: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e6ed; }
        th { background: #eaf0f6; color: #4a90e2; font-weight: bold; }
        tr:nth-child(even) { background: #f6f8fa; }
        tr:hover { background: #eef1f4; }
        .nav-link { display: inline-block; padding: 8px 16px; background: #4a90e2; color: #fff; text-decoration: none; border-radius: 5px; margin-bottom: 20px; }
        .nav-link:hover { background: #357ab8; }
        .year-select { text-align: center; margin-bottom: 20px; }
        .year-select select { font-size: 1em; padding: 5px 10px; }
    </style>
</head>
<body>
    <div class="header-container">
        <?php include 'header.php'; ?>
    </div>
    <div class="stats-container">
        <h1>Statistiques de l'agenda</h1>

        <div class="year-select">
            <form method="get">
                Année :
                <select name="annee" onchange="this.form.submit()">
                    <?php for ($y = date('Y') - 5; $y <= date('Y') + 5; $y++) {
                        echo '<option value="' . $y . '"' . ($y == $annee ? ' selected' : '') . '>' . $y . '</option>';
                    } ?>
                </select>
            </form>
        </div>

        <div class="chart-grid">
            <div class="chart-card">
                <h2>Chiffre d'affaires par type de nettoyage</h2>
                <canvas id="caParTypeNettoyageChart"></canvas>
            </div>
            <div class="chart-card">
                <h2>Nombre de rendez-vous par mois</h2>
                <canvas id="rdvParMoisChart"></canvas>
            </div>
            <div class="chart-card">
                <h2>Chiffre d'affaires par mois</h2>
                <canvas id="caParMoisChart"></canvas>
            </div>
        </div>

        <div class="chart-grid" style="margin-top: 40px;">
            <div class="table-card">
                <h2>Chiffre d'affaires par client</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Chiffre d'affaires</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($caParClient)): ?>
                            <?php foreach ($caParClient as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['nom']); ?></td>
                                    <td><?php echo number_format($item['ca_total'], 2, ',', ' '); ?> €</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="2">Aucune donnée disponible pour cette année.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-card">
                <h2>Clients les plus fidèles</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Nombre de rendez-vous</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($clientsFideles)): ?>
                            <?php foreach ($clientsFideles as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['nom']); ?></td>
                                    <td><?php echo htmlspecialchars($item['nb_rdv']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="2">Aucune donnée disponible pour cette année.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-card">
                <h2>Répartition géographique</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Ville</th>
                            <th>Nombre de rendez-vous</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($repartitionGeo)): ?>
                            <?php foreach ($repartitionGeo as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['ville']); ?></td>
                                    <td><?php echo htmlspecialchars($item['nb_rdv']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="2">Aucune donnée disponible pour cette année.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        // Data et configuration pour le graphique Chiffre d'affaires par type de nettoyage
        const caParTypeData = {
            labels: <?php echo json_encode(array_column($caParType, 'nettoyage')); ?>,
            datasets: [{
                label: 'Chiffre d\'affaires (€)',
                data: <?php echo json_encode(array_column($caParType, 'ca_total')); ?>,
                backgroundColor: [
                    '#4a90e2', '#2ecc71', '#f8bbd0', '#ffeb3b', '#e57373', '#ba68c8', '#8bc34a'
                ],
                hoverOffset: 4
            }]
        };
        const caParTypeConfig = {
            type: 'pie',
            data: caParTypeData,
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) { label += ': '; }
                                if (context.parsed !== null) {
                                    label += new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' }).format(context.parsed);
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        };
        new Chart(document.getElementById('caParTypeNettoyageChart'), caParTypeConfig);


        // Data et configuration pour le graphique Nombre de rendez-vous par mois
        const rdvParMoisData = {
            labels: <?php echo json_encode(array_values(getMoisNoms())); ?>,
            datasets: [{
                label: 'Nombre de rendez-vous',
                data: <?php echo json_encode($rdvParMois); ?>,
                backgroundColor: '#2ecc71',
                borderColor: '#25a25a',
                borderWidth: 1
            }]
        };
        const rdvParMoisConfig = {
            type: 'bar',
            data: rdvParMoisData,
            options: {
                scales: {
                    y: { beginAtZero: true }
                }
            }
        };
        new Chart(document.getElementById('rdvParMoisChart'), rdvParMoisConfig);

        // Data et configuration pour le graphique Chiffre d'affaires par mois
        const caParMoisData = {
            labels: <?php echo json_encode(array_values(getMoisNoms())); ?>,
            datasets: [{
                label: 'Chiffre d\'affaires (€)',
                data: <?php echo json_encode($caParMois); ?>,
                backgroundColor: '#4a90e2',
                borderColor: '#357ab8',
                borderWidth: 1
            }]
        };
        const caParMoisConfig = {
            type: 'bar',
            data: caParMoisData,
            options: {
                scales: {
                    y: { beginAtZero: true }
                }
            }
        };
        new Chart(document.getElementById('caParMoisChart'), caParMoisConfig);
    </script>
</body>
</html>