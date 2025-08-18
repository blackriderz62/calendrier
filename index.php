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
        // Utilisation de password_verify() pour vérifier le mot de passe
        if (password_verify($_POST['login_pw'], $hashed_password)) {
            $_SESSION['auth'] = true;
            header('Location: '.basename(__FILE__));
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

// --- Fonctions utilitaires MySQL ---
function getRdvAll($pdo) {
    $stmt = $pdo->query('SELECT rdv.*, clients.nom as client_nom FROM rdv LEFT JOIN clients ON rdv.client_id = clients.id ORDER BY rdv.date, rdv.heure');
    $rdv = [];
    foreach ($stmt as $row) {
        $rdv[$row['date']][] = [
            'id' => $row['id'],
            'titre' => $row['titre'],
            'heure' => $row['heure'],
            'description' => $row['description'],
            'telephone' => $row['telephone'],
            'ville' => $row['ville'],
            'prix' => $row['prix'],
            'nettoyage' => $row['nettoyage'],
            'statut' => $row['statut'],
            'client_id' => $row['client_id'],
            'client_nom' => $row['client_nom']
        ];
    }
    return $rdv;
}
function getRdvByDate($pdo, $date) {
    $stmt = $pdo->prepare('SELECT rdv.*, clients.nom as client_nom FROM rdv LEFT JOIN clients ON rdv.client_id = clients.id WHERE rdv.date = ? ORDER BY rdv.heure');
    $stmt->execute([$date]);
    return $stmt->fetchAll();
}
function addRdv($pdo, $date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage, $statut, $client_id = null) {
    $stmt = $pdo->prepare('INSERT INTO rdv (date, heure, titre, description, telephone, ville, prix, nettoyage, statut, client_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage, $statut, $client_id]);
}
function updateRdv($pdo, $id, $date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage, $statut, $client_id = null) {
    $stmt = $pdo->prepare('UPDATE rdv SET date=?, heure=?, titre=?, description=?, telephone=?, ville=?, prix=?, nettoyage=?, statut=?, client_id=? WHERE id=?');
    $stmt->execute([$date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage, $statut, $client_id, $id]);
}
function deleteRdv($pdo, $id) {
    $stmt = $pdo->prepare('DELETE FROM rdv WHERE id=?');
    $stmt->execute([$id]);
}
function getClients($pdo) {
    $stmt = $pdo->query('SELECT id, nom, telephone, email, adresse FROM clients ORDER BY nom');
    return $stmt->fetchAll();
}

function addClient($pdo, $nom, $telephone = null, $email = null, $adresse = null) {
    $stmt = $pdo->prepare('INSERT INTO clients (nom, telephone, email, adresse) VALUES (?, ?, ?, ?)');
    $stmt->execute([$nom, $telephone, $email, $adresse]);
    return $pdo->lastInsertId();
}

function updateClient($pdo, $id, $nom, $telephone = null, $email = null, $adresse = null) {
    $stmt = $pdo->prepare('UPDATE clients SET nom=?, telephone=?, email=?, adresse=? WHERE id=?');
    $stmt->execute([$nom, $telephone, $email, $adresse, $id]);
}
function deleteClient($pdo, $id) {
    $pdo->prepare('UPDATE rdv SET client_id = NULL WHERE client_id = ?')->execute([$id]);
    $pdo->prepare('DELETE FROM clients WHERE id=?')->execute([$id]);
}

// --- NOUVELLES FONCTIONS POUR LES NOTES ---
function getNotesAll($pdo) {
    $stmt = $pdo->query('SELECT * FROM notes ORDER BY date');
    $notes = [];
    foreach ($stmt as $row) {
        $notes[$row['date']][] = [
            'id' => $row['id'],
            'titre' => $row['titre']
        ];
    }
    return $notes;
}
function addNote($pdo, $date, $titre) {
    $stmt = $pdo->prepare('INSERT INTO notes (date, titre) VALUES (?, ?)');
    $stmt->execute([$date, $titre]);
}
function updateNote($pdo, $id, $titre) {
    $stmt = $pdo->prepare('UPDATE notes SET titre=? WHERE id=?');
    $stmt->execute([$titre, $id]);
}
function deleteNote($pdo, $id) {
    $stmt = $pdo->prepare('DELETE FROM notes WHERE id=?');
    $stmt->execute([$id]);
}

// --- Gestion des ajouts/édition/suppression ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_rdv'], $_POST['id'])) {
    deleteRdv($pdo, (int)$_POST['id']);
    header('Location: ?mois=' . ($_POST['mois'] ?? date('n')) . '&annee=' . ($_POST['annee'] ?? date('Y')));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['date'], $_POST['titre']) && !isset($_POST['delete_rdv']) && !isset($_POST['is_note'])) {
    $date = $_POST['date'];
    $client_id = !empty($_POST['client_id']) ? (int)$_POST['client_id'] : null;
    $titre = trim($_POST['titre']);
    $heure = trim($_POST['heure'] ?? '');
    $desc = trim($_POST['desc'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $prix = trim($_POST['prix'] ?? '');
    $nettoyage = trim($_POST['nettoyage'] ?? '');
    $statut = trim($_POST['statut'] ?? 'À confirmer');
    if ($titre) {
        if (isset($_POST['edit_rdv']) && isset($_POST['id'])) {
            updateRdv($pdo, (int)$_POST['id'], $date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage, $statut, $client_id);
        } else {
            addRdv($pdo, $date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage, $statut, $client_id);
        }
    }
    header('Location: ?mois=' . ($_POST['mois'] ?? date('n')) . '&annee=' . ($_POST['annee'] ?? date('Y')));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_client_from_modal'])) {
    $nom = trim($_POST['client_nom_new']);
    $telephone = trim($_POST['client_tel_new'] ?? '');
    $adresse = trim($_POST['client_adresse_new'] ?? '');
    if ($nom) {
        addClient($pdo, $nom, $telephone, null, $adresse);
    }
    header('Location: ?mois=' . ($_POST['mois'] ?? date('n')) . '&annee=' . ($_POST['annee'] ?? date('Y')));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['client_nom'])) {
    $nom = trim($_POST['client_nom']);
    $telephone = trim($_POST['client_telephone'] ?? '');
    $email = trim($_POST['client_email'] ?? '');
    $adresse = trim($_POST['client_adresse'] ?? '');
    if (isset($_POST['edit_client']) && isset($_POST['client_id_edit'])) {
        updateClient($pdo, (int)$_POST['client_id_edit'], $nom, $telephone, $email, $adresse);
    } else {
        addClient($pdo, $nom, $telephone, $email, $adresse);
    }
    header('Location: '.basename(__FILE__, '.php') . '_gestion.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_client'], $_POST['client_id_delete'])) {
    deleteClient($pdo, (int)$_POST['client_id_delete']);
    header('Location: '.basename(__FILE__, '.php') . '_gestion.php');
    exit;
}
// --- GESTION DES REQUETES POUR LES NOTES (MODIFIÉ) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['is_note'])) {
    if (isset($_POST['delete_note']) && isset($_POST['id'])) {
        deleteNote($pdo, (int)$_POST['id']);
    } else {
        $titre = trim($_POST['titre']);
        if ($titre) {
            // Logique pour l'ajout ou la mise à jour sur plusieurs dates
            $dates = explode(',', $_POST['dates']);
            if (isset($_POST['edit_note']) && isset($_POST['id'])) {
                // Si c'est une édition, on supprime l'ancienne note
                deleteNote($pdo, (int)$_POST['id']);
            }
            foreach ($dates as $date) {
                $date = trim($date);
                if (!empty($date)) {
                     addNote($pdo, $date, $titre);
                }
            }
        }
    }
    header('Location: ?mois=' . ($_POST['mois'] ?? date('n')) . '&annee=' . ($_POST['annee'] ?? date('Y')));
    exit;
}

// --- GESTION DU DRAG & DROP POUR DÉPLACER UN RENDEZ-VOUS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['move_rdv_id'], $_POST['move_rdv_date'])) {
    $id = (int)$_POST['move_rdv_id'];
    $newDate = $_POST['move_rdv_date'];
    $stmt = $pdo->prepare('UPDATE rdv SET date=? WHERE id=?');
    $stmt->execute([$newDate, $id]);
    header('Location: ?mois=' . ($_POST['mois'] ?? date('n')) . '&annee=' . ($_POST['annee'] ?? date('Y')));
    exit;
}

// --- Récupération des paramètres de date ---
$mois = isset($_GET['mois']) ? (int)$_GET['mois'] : date('n');
$annee = isset($_GET['annee']) ? (int)$_GET['annee'] : date('Y');
$jours = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
$moisNoms = [1=>'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
$rdv = getRdvAll($pdo);
$notes = getNotesAll($pdo);
$clients = getClients($pdo);

// Création d'un tableau associatif des clients pour un accès facile en JS
$clientsData = [];
foreach ($clients as $client) {
    $clientsData[$client['id']] = $client;
}
$premierJour = mktime(0,0,0,$mois,1,$annee);
$nbJours = date('t', $premierJour);
$decalage = date('N', $premierJour) - 1; // 0 = lundi, 6 = dimanche

// --- Jours fériés français ---
function getFrenchHolidays($annee) {
    $easter = easter_date($annee);
    $holidays = [
        sprintf('%04d-01-01', $annee) => "Jour de l'An",
        date('Y-m-d', strtotime('+1 day', $easter)) => 'Lundi de Pâques',
        sprintf('%04d-05-01', $annee) => 'Fête du Travail',
        sprintf('%04d-05-08', $annee) => 'Victoire 1945',
        date('Y-m-d', strtotime('+39 days', $easter)) => 'Ascension',
        date('Y-m-d', strtotime('+50 days', $easter)) => 'Lundi de Pentecôte',
        sprintf('%04d-07-14', $annee) => 'Fête Nationale',
        sprintf('%04d-08-15', $annee) => 'Assomption',
        sprintf('%04d-11-01', $annee) => 'Toussaint',
        sprintf('%04d-11-11', $annee) => 'Armistice',
        sprintf('%04d-12-25', $annee) => 'Noël',
    ];
    return $holidays;
}
$joursFeries = getFrenchHolidays($annee);

// Icônes pour chaque type de nettoyage
$nettoyageIcons = [
    'Voitures' => '🚗',
    'Canapé' => '🛋️',
    'Matelas' => '🛏️',
    'Tapis' => '🧼',
    'Moquette' => '🧽',
    'Chaises' => '🪑',
    'autres' => '✨'
];
// Couleurs de fond pour chaque type de nettoyage
$nettoyageColors = [
    'Voitures' => '#90caf9',
    'Canapé' => '#2ecc71',
    'Matelas' => '#fff9c4',
    'Tapis' => '#fff9c4',
    'Moquette' => '#f8bbd0',
    'Chaises' => '#f8bbd0',
    'autres' => '#8bc34a'
];
// Couleurs pour chaque statut
$statutColors = [
    'À confirmer' => '#ffeb3b',
    'Confirmé' => '#4caf50',
    'Terminé' => '#2196f3',
    'Annulé' => '#f44336',
    'À recontacter' => '#ff9800'
];

// --- Export TXT de tous les rendez-vous depuis la base ---
if (isset($_GET['export_txt'])) {
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="agenda_rdv.txt"');
    $rdv = getRdvAll($pdo);
    $joursSemaine = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
    $moisNoms = [1=>'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
    $moisExport = isset($_GET['mois']) ? (int)$_GET['mois'] : date('n');
    $anneeExport = isset($_GET['annee']) ? (int)$_GET['annee'] : date('Y');
    $moisNomExport = $moisNoms[$moisExport];
    $txt = "Bonjour Jérôme, voici tes rdv du mois de $moisNomExport $anneeExport\n\n";
    ksort($rdv);
    foreach ($rdv as $date => $list) {
        $ts = strtotime($date);
        $moisRdv = (int)date('n', $ts);
        $anneeRdv = (int)date('Y', $ts);
        if ($moisRdv !== $moisExport || $anneeRdv !== $anneeExport) continue;
        $jourNom = $joursSemaine[date('w', $ts)];
        $jourNum = date('j', $ts);
        $moisNom = $moisNoms[$moisRdv];
        $annee = date('Y', $ts);
        foreach ($list as $r) {
            $ligne = $jourNom.' ('.$jourNum.' '.$moisNom.' '.$annee.')';
            if (!empty($r['heure'])) $ligne .= ' ('.$r['heure'].')';
            $ligne .= ' - '.$r['titre'];
            $ligne .= ' | '.($r['description'] ?? '');
            if (!empty($r['ville'])) $ligne .= ' - '.$r['ville'];
            if (!empty($r['telephone'])) $ligne .= ' - '.$r['telephone'];
            if ($r['prix'] !== null && $r['prix'] !== '') $ligne .= ' - '.$r['prix'].' €';
            if ($r['nettoyage']) {
                $ligne .= ' - '.$r['nettoyage'];
            }
            if ($r['statut']) {
                $ligne .= ' - Statut : '.$r['statut'];
            }
            $txt .= trim($ligne)."\n";
            $txt .= str_repeat('-', 38)."\n";
        }
    }
    echo $txt;
    exit;
}

// --- GESTION DES STATISTIQUES POUR LES GRAPHIQUES ---
$statsData = [
    'rdv_par_type_nettoyage' => [],
    'ca_par_mois' => [],
    'rdv_par_mois' => [],
    'ca_total_annee' => 0,
];

// Répartition des types de nettoyage pour l'année en cours
$stmt = $pdo->prepare('SELECT nettoyage, COUNT(*) as count FROM rdv WHERE YEAR(date) = ? AND nettoyage IS NOT NULL AND nettoyage != "" GROUP BY nettoyage');
$stmt->execute([$annee]);
$statsData['rdv_par_type_nettoyage'] = $stmt->fetchAll();

// Chiffre d'affaires et nombre de rdv par mois pour l'année en cours
for ($m = 1; $m <= 12; $m++) {
    $stmt = $pdo->prepare('SELECT SUM(prix) as ca_total, COUNT(*) as nb_rdv FROM rdv WHERE YEAR(date) = ? AND MONTH(date) = ? AND prix IS NOT NULL');
    $stmt->execute([$annee, $m]);
    $data = $stmt->fetch();
    $statsData['ca_par_mois'][] = $data['ca_total'] !== null ? (float)$data['ca_total'] : 0;
    $statsData['rdv_par_mois'][] = (int)$data['nb_rdv'];
}

// Chiffre d'affaires total de l'année
$statsData['ca_total_annee'] = array_sum($statsData['ca_par_mois']);

// Nombre de rendez-vous par mois
$nbRdvMois = $statsData['rdv_par_mois'][$mois - 1];
// Chiffre d'affaires total du mois
$totalPrix = $statsData['ca_par_mois'][$mois - 1];
$totalPrix = number_format($totalPrix, 2, ',', ' ');
// Types de nettoyage les plus demandés
$topNettoyage = 'Aucun';
$maxCount = 0;
foreach ($statsData['rdv_par_type_nettoyage'] as $item) {
    if ($item['count'] > $maxCount) {
        $maxCount = $item['count'];
        $topNettoyage = $item['nettoyage'] . ' (' . $item['count'] . ' fois)';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Agenda mensuel</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    body { font-family: Arial, sans-serif; background: #648DF5; margin: 0; padding: 0; min-height: 100vh; }
    .header-container { max-width: 1500px; margin: 0 auto; }
    /* Changement ici pour harmoniser les couleurs */
    .agenda-container, .stats-container, .chart-container { background: #eaf0f6; }
    .agenda-container { max-width: 1500px; margin: 30px auto; border-radius: 10px; box-shadow: 0 2px 8px #0001; padding: 20px; overflow-x: auto; }
    h1 { text-align: center; margin-bottom: 10px; }
    .mois-select { text-align: center; margin-bottom: 20px; }
    .mois-select select, .mois-select button { font-size: 1em; padding: 5px 10px; margin: 0 2px; }
    table.calendrier { width: 100%; min-width: 900px; border-collapse: separate; border-spacing: 5px; background: #f9fbfd; }
    table.calendrier th { height: 32px; text-align: center; vertical-align: middle; border: 1px solid #90caf9; position: relative; font-size: 0.92em; background: #eaf0f6; font-weight: bold; }
    .calendrier th:first-child { width: 38px !important; min-width: 38px !important; max-width: 38px !important; }
    table.calendrier td { width: 180px; min-width: 180px; height: 170px; text-align: left; vertical-align: top; border: 1px solid #90caf9; position: relative; font-size: 1.18em; background-color: #FFC294; }
    table.calendrier th { background: #eaf0f6; font-weight: bold; text-align: center; }
    .jour-num { font-weight: bold; display: inline-block; margin: 4px 0 2px 4px; }
    .today {
        border: 4px solid #000 !important;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.2);
        padding: 8px !important; /* Augmentation du padding pour agrandir la case */
    }
    .today .jour-num {
        font-size: 1.5em !important;
        font-weight: bold !important;
    }
    .ajouter-btn { position: absolute; top: 4px; right: 4px; background: #4a90e2; color: #fff; border: none; border-radius: 50%; width: 22px; height: 22px; font-size: 16px; cursor: pointer; }
    .ajouter-note-btn { background: #2ecc71; right: 30px; }
    .rdv-list { margin: 22px 0 0 0; padding: 0; list-style: none; }
    .rdv-item {
        color: #111 !important;
        font-weight: bold;
        font-size: 0.95em;
    }
    .rdv-heure {
        color: #4a90e2;
        font-weight: bold;
        margin-right: 4px;
        font-size: 0.95em;
    }
    .modal-bg { display: none; position: fixed; top:0; left:0; width:100vw; height:100vh; background: #0005; z-index: 10; }
    /* Changement ici pour harmoniser les couleurs */
    .modal { background: #eaf0f6; border-radius: 8px; max-width: 350px; margin: 100px auto; padding: 20px; position: relative; box-shadow: 0 2px 10px #0002; }
    .modal h2 { margin-top: 0; }
    .close-modal { position: absolute; top: 8px; right: 12px; background: none; border: none; font-size: 1.3em; cursor: pointer; color: #888; }
    .ajouter-form input, .ajouter-form textarea, .ajouter-form select { width: 100%; margin-bottom: 8px; padding: 6px; border: 1px solid #cfd8dc; border-radius: 4px; }
    .ajouter-form button[type=submit] { width: 100%; background: #4a90e2; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; }
    .ajouter-form button[type=submit]:hover { background: #357ab8; }
    .rdv-badge {
        display: inline-block;
        background: #43a047;
        color: #fff;
        border-radius: 50%;
        font-size: 0.85em;
        min-width: 22px;
        height: 22px;
        line-height: 22px;
        text-align: center;
        margin-left: 5px; /* MODIFIÉ: Positionné à côté du numéro de jour */
        z-index: 2;
        box-shadow: 0 1px 2px #0002;
    }
    .nav-btn {
        display: inline-block;
        background: #eaf0f6;
        color: #357ab8;
        border: 1px solid #b0c4de;
        border-radius: 4px;
        padding: 4px 10px;
        margin: 0 4px;
        text-decoration: none;
        font-size: 1em;
        transition: background 0.2s;
    }
    .nav-btn:hover {
        background: #dbeafe;
    }
    .today-btn {
        font-weight: bold;
        color: #fff;
        background: #4a90e2;
        border: none;
        margin-left: 10px;
    }
    .today-btn:hover {
        background: #357ab8;
    }
    @media (max-width: 600px) {
        .agenda-container { padding: 5px; }
        table.calendrier th, table.calendrier td { height: 60px; font-size: 0.95em; }
    }
    .edit-rdv:focus, .edit-rdv:hover {
        outline: 2px solid #4a90e2;
        background: #dbeafe;
    }
    .rdv-list li {
        display: block;
        margin-bottom: 2px;
    }
    .stats-container {
        max-width: 900px; /* MODIFIÉ: Revert à 900px */
        margin: 20px auto;
        border-radius: 8px;
        padding: 20px;
        box-shadow: 0 1px 4px #0001;
        text-align: center;
    }
    .stats-container h3 {
        margin-top: 0;
        margin-bottom: 15px;
        color: #4a90e2;
    }
    .stats-items {
        display: flex;
        justify-content: space-around;
        flex-wrap: wrap;
        gap: 15px;
    }
    .stat-item {
        background: #f9fbfd;
        padding: 15px;
        border-radius: 8px;
        flex: 1;
        min-width: 200px;
        box-shadow: 0 1px 2px #0001;
    }
    .stat-label {
        font-size: 0.9em;
        color: #666;
        margin-bottom: 5px;
    }
    .stat-value {
        font-size: 1.5em;
        font-weight: bold;
        color: #111;
    }
    .statut-badge {
        display: inline-block;
        font-size: 0.8em;
        font-weight: bold;
        padding: 2px 6px;
        border-radius: 4px;
        margin-left: 5px;
        color: #111;
        border: 1px solid rgba(0,0,0,0.2);
    }
    /* Styles pour les graphiques */
    .chart-container {
        max-width: 900px; /* MODIFIÉ: Revert à 900px */
        margin: 30px auto;
        border-radius: 10px;
        box-shadow: 0 2px 8px #0001;
        padding: 20px;
    }
    .chart-container h3 {
        text-align: center;
        color: #4a90e2;
        margin-top: 0;
    }
    .chart-item {
        margin-bottom: 20px;
    }
    .chart-item:last-child {
        margin-bottom: 0;
    }
    #add-client-btn {
        background: #4a90e2;
        color: #fff;
        border: none;
        border-radius: 50%;
        width: 24px;
        height: 24px;
        line-height: 24px;
        font-size: 1.2em;
        cursor: pointer;
        vertical-align: middle;
        margin-left: 5px;
    }
    /* Nouvelle classe pour l'affichage du prix */
.total-price-display {
    text-align: center;
    margin: 10px auto;
    padding: 8px;
    background: #eaf0f6;
    border-radius: 8px;
    font-weight: bold;
    color: #357ab8;
    max-width: 620px;
    font-size: 1.25em; /* Augmenté */
    box-shadow: 0 1px 2px #0001;
    border: 1px solid black; /* Cette ligne ajoute la bordure noire fine */
}
    /* Styles pour les notes */
    .note-list { margin: 0; padding: 0; list-style: none; }
    .note-item {
        color: #388e3c !important;
        font-weight: bold;
        font-size: 0.95em;
        cursor: pointer;
        border-left: 3px solid #2ecc71;
        padding: 2px 0 2px 5px;
        margin: 2px 0;
        position: relative;
    }
    .note-item:hover {
        background-color: #f1f8e9;
    }
    .copy-note-btn {
        position: absolute;
        right: 4px;
        top: 2px;
        background: #fff;
        border: 1px solid #ccc;
        border-radius: 3px;
        padding: 2px 5px;
        font-size: 0.8em;
        cursor: pointer;
        visibility: hidden;
        opacity: 0;
        transition: opacity 0.2s, visibility 0.2s;
    }
    .note-item:hover .copy-note-btn { visibility: visible; opacity: 1; }

    /* Nouveaux styles pour le texte en rouge et néon */
    .neon-red {
        color: red !important;
        font-weight: bold !important;
        text-shadow: 0 0 5px #ff0000, 0 0 10px #ff0000, 0 0 15px #ff0000;
        font-size: 1.25em;
    }
    
    .filtered-results-container {
        max-width: 900px;
        margin: 20px auto;
        background: #eaf0f6;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 8px #0001;
        display: none; /* Caché par défaut */
    }
</style>
</head>
<body>
<audio id="notificationSound" src="https://www.soundjay.com/buttons/sounds/button-3.mp3" preload="auto"></audio>
<div class="header-container">
    <?php include 'header.php'; ?>
</div>

<div class="agenda-container">
    <form method="get" class="search-form" style="text-align:center; margin-bottom:18px;">
        <span style="font-size:1.2em;vertical-align:middle;">🔍</span>
        <input type="text" name="recherche" placeholder="Rechercher un rendez-vous (mot-clé ou date AAAA-MM-JJ)" value="<?php echo htmlspecialchars($_GET['recherche'] ?? ''); ?>" style="width:320px;max-width:90%;padding:6px 10px;border:1px solid #b0c4de;border-radius:4px;font-size:1em;">
        <button type="submit" style="padding:6px 16px; background:#4a90e2; color:#fff; border:none; border-radius:4px; font-size:1em; cursor:pointer;">Rechercher</button>
    </form>
    
    <div class="total-price-display">
        Prix total pour <?php echo htmlspecialchars($moisNoms[$mois] ?? '') . ' ' . htmlspecialchars($annee ?? ''); ?> : <span class="neon-red"><?php echo htmlspecialchars($totalPrix ?? ''); ?> €</span>
    </div>

    <?php
    if (!empty($_GET['recherche'])) {
        $q = mb_strtolower(trim($_GET['recherche']));
        $results = [];
        foreach ($rdv as $date => $list) {
            foreach ($list as $idx => $r) {
                $txt = mb_strtolower($r['titre'].' '.$r['description'].' '.$r['heure'].' '.$date.' '.$r['client_nom']);
                if (strpos($txt, $q) !== false) {
                    $results[] = [
                        'date' => $date,
                        'heure' => $r['heure'],
                        'titre' => $r['titre'],
                        'desc' => $r['description'],
                        'statut' => $r['statut'],
                        'client_nom' => $r['client_nom'],
                        'idx' => $idx,
                        'id' => $r['id'],
                        'telephone' => $r['telephone'],
                        'ville' => $r['ville'],
                        'prix' => $r['prix'],
                        'nettoyage' => $r['nettoyage'],
                        'client_id' => $r['client_id']
                    ];
                }
            }
        }
        foreach ($notes as $date => $list) {
            foreach ($list as $n) {
                $txt = mb_strtolower($n['titre'].' '.$date);
                if (strpos($txt, $q) !== false) {
                     $results[] = [
                        'date' => $date,
                        'titre' => $n['titre'],
                        'id' => $n['id'],
                        'is_note' => true
                    ];
                }
            }
        }
        echo '<div style="max-width:600px;margin:0 auto 18px auto;background:#f9fbfd;border-radius:8px;padding:12px 18px;box-shadow:0 1px 4px #0001;">';
        echo '<b>Résultats de la recherche :</b><br>';
        if ($results) {
            echo '<ul style="list-style:none;padding:0;margin:0">';
            foreach ($results as $res) {
                echo '<li style="margin:8px 0;padding:8px 0;border-bottom:1px solid #e0e6ed;">';
                if (isset($res['is_note'])) {
                    $dataEdit = 'data-date="'.htmlspecialchars($res['date'] ?? '',ENT_QUOTES).'" data-id="'.htmlspecialchars($res['id'] ?? '',ENT_QUOTES).'" data-titre="'.htmlspecialchars($res['titre'] ?? '',ENT_QUOTES).'"';
                    echo '<b>'.htmlspecialchars($res['date'] ?? '').'</b> <span style="color:#388e3c">📝 Note :</span> ';
                    echo '<span class="note-item edit-note" tabindex="0" style="cursor:pointer;display:inline-block;" '.$dataEdit.' title="Modifier ou supprimer">'.htmlspecialchars($res['titre'] ?? '').'</span>';
                } else {
                    echo '<b>'.htmlspecialchars($res['date'] ?? '').'</b>';
                    if ($res['heure']) echo ' <span style="color:#4a90e2">'.htmlspecialchars($res['heure'] ?? '').'</span>';
                    $dataEdit = 'data-date="'.htmlspecialchars($res['date'] ?? '',ENT_QUOTES).'" data-id="'.htmlspecialchars($res['id'] ?? '', ENT_QUOTES).'" data-titre="'.htmlspecialchars($res['titre'] ?? '',ENT_QUOTES).'" data-heure="'.htmlspecialchars($res['heure'] ?? '',ENT_QUOTES).'" data-desc="'.htmlspecialchars($res['desc'] ?? '',ENT_QUOTES).'" data-telephone="'.htmlspecialchars($res['telephone'] ?? '',ENT_QUOTES).'" data-ville="'.htmlspecialchars($res['ville'] ?? '',ENT_QUOTES).'" data-prix="'.htmlspecialchars($res['prix'] ?? '',ENT_QUOTES).'" data-nettoyage="'.htmlspecialchars($res['nettoyage'] ?? '',ENT_QUOTES).'" data-statut="'.htmlspecialchars($res['statut'] ?? '',ENT_QUOTES).'" data-client-id="'.htmlspecialchars($res['client_id'] ?? '',ENT_QUOTES).'"';
                    echo ' <span class="rdv-item edit-rdv" tabindex="0" style="cursor:pointer;display:inline-block;" '.$dataEdit.' title="Modifier ou supprimer">'.htmlspecialchars($res['titre'] ?? '').'</span>';
                    if ($res['statut']) echo ' <span class="statut-badge" style="background:'.($statutColors[$res['statut']] ?? '#ccc').';">'.htmlspecialchars($res['statut'] ?? '').'</span>';
                    if ($res['desc']) echo '<br><small>'.nl2br(htmlspecialchars($res['desc'] ?? '')).'</small>';
                }
                echo '</li>';
            }
            echo '</ul>';
        } else {
            echo '<span style="color:#888">Aucun résultat.</span>';
        }
        echo '</div>';
    }
    ?>
    <h1 style="display:flex;align-items:center;justify-content:center;gap:18px;"><span style="font-size:1.3em;">📅</span>Vous avais (<?php echo htmlspecialchars($nbRdvMois ?? ''); ?>) rendez-vous ce mois-ci
        <a href="?export_txt=1&mois=<?php echo htmlspecialchars($mois ?? ''); ?>&annee=<?php echo htmlspecialchars($annee ?? ''); ?>" style="font-size:0.7em;padding:6px 16px;background:#4a90e2;color:#fff;border-radius:5px;margin-left:10px;text-decoration:none;">Télécharger tout (.txt)</a>
    </h1>
    <form class="mois-select" method="get">
        <?php
        $moisPrec = $mois - 1;
        $anneePrec = $annee;
        if ($moisPrec < 1) { $moisPrec = 12; $anneePrec--; }
        $moisSuiv = $mois + 1;
        $anneeSuiv = $annee;
        if ($moisSuiv > 12) { $moisSuiv = 1; $anneeSuiv++; }
        ?>
        <a href="?mois=<?php echo htmlspecialchars($moisPrec ?? ''); ?>&annee=<?php echo htmlspecialchars($anneePrec ?? ''); ?>" class="nav-btn" title="Mois précédent">←</a>
        <select name="mois">
            <?php foreach ($moisNoms as $i=>$nom) echo '<option value="'.htmlspecialchars($i ?? '').'"'.($i==$mois?' selected':'').'>'.htmlspecialchars($nom ?? '').'</option>'; ?>
        </select>
        <select name="annee">
            <?php for ($y = date('Y')-3; $y <= date('Y')+3; $y++) echo '<option value="'.htmlspecialchars($y ?? '').'"'.($y==$annee?' selected':'').'>'.htmlspecialchars($y ?? '').'</option>'; ?>
        </select>
        <button type="submit">Aller</button>
        <a href="?mois=<?php echo htmlspecialchars(date('n') ?? ''); ?>&annee=<?php echo htmlspecialchars(date('Y') ?? ''); ?>" class="nav-btn today-btn" title="Aujourd'hui">Aujourd'hui</a>
        <a href="?mois=<?php echo htmlspecialchars($moisSuiv ?? ''); ?>&annee=<?php echo htmlspecialchars($anneeSuiv ?? ''); ?>" class="nav-btn" title="Mois Suivant">→</a>
    </form>
    <table class="calendrier">
        <tr>
            <th>Sem.</th>
            <th>Lun</th>
            <th>Mar</th>
            <th>Mer</th>
            <th>Jeu</th>
            <th>Ven</th>
            <th>Sam</th>
            <th>Dim</th>
        </tr>
        <?php
        $nbCases = $decalage + $nbJours;
        $nbSemaines = ceil($nbCases / 7);
        for ($l=0; $l<$nbSemaines; $l++) {
            echo '<tr>';
            $premierJourLigne = 1 + $l * 7 - $decalage;
            $lundiTimestamp = mktime(0,0,0,$mois,$premierJourLigne,$annee);
            if ($lundiTimestamp < mktime(0,0,0,$mois,1,$annee)) $lundiTimestamp = mktime(0,0,0,$mois,1,$annee);
            $numSemaine = (int)date('W', $lundiTimestamp);
            echo '<th>'.htmlspecialchars($numSemaine ?? '').'</th>';
            for ($j=0; $j<7; $j++) {
                $cell = $l * 7 + $j;
                $jour = $cell - $decalage + 1;
                if ($cell < $decalage || $jour < 1 || $jour > $nbJours) {
                    echo '<td></td>';
                } else {
                    $date = sprintf('%04d-%02d-%02d', $annee, $mois, $jour);
                    $style = '';
                    $isFerie = isset($joursFeries[$date]);
                    if ($isFerie) {
                        $style = 'background:#bdbdbd; border: 2px solid #d32f2f;';
                    } elseif ($j == 5 || $j == 6) {
                        $style = 'background:#1565c0;';
                    }
                    if (!empty($rdv[$date]) && !empty($rdv[$date][0]['nettoyage']) && isset($nettoyageColors[$rdv[$date][0]['nettoyage']])) {
                        $style .= 'background:' . ($nettoyageColors[$rdv[$date][0]['nettoyage']] ?? '#fff') . ';';
                    }
                    $isToday = ($date === date('Y-m-d'));
                    $todayClass = $isToday ? ' today' : '';
                    echo '<td class="cal-td'.$todayClass.'" data-date="'.htmlspecialchars($date ?? '').'"'.($style ? ' style="'.$style.'"' : '').'>';
                    echo '<span class="jour-num">'.htmlspecialchars($jour ?? '').'</span>';
                    if (!empty($rdv[$date])) {
                        echo '<span class="rdv-badge">'.htmlspecialchars(count($rdv[$date]) ?? '').'</span>';
                    }
                    if ($isFerie) echo '<br><span style="color:#d32f2f;font-size:0.95em;font-weight:bold">'.htmlspecialchars($joursFeries[$date] ?? '').'</span>';
                    
                    // Nouveaux boutons pour ajouter RDV et Note
                    echo '<button class="ajouter-btn ajouter-rdv-btn" data-date="'.htmlspecialchars($date ?? '').'" title="Ajouter un rendez-vous">+</button>';
                    echo '<button class="ajouter-btn ajouter-note-btn" data-date="'.htmlspecialchars($date ?? '').'" title="Ajouter une note">📝</button>';
                    
                    if (!empty($rdv[$date])) {
                        echo '<ul class="rdv-list">';
                        foreach ($rdv[$date] as $r) {
                            $dataEdit = 'data-date="'.htmlspecialchars($date ?? '',ENT_QUOTES).'" data-id="'.htmlspecialchars($r['id'] ?? '',ENT_QUOTES).'" data-titre="'.htmlspecialchars($r['titre'] ?? '',ENT_QUOTES).'" data-heure="'.htmlspecialchars($r['heure'] ?? '',ENT_QUOTES).'" data-desc="'.htmlspecialchars($r['description'] ?? '',ENT_QUOTES).'" data-telephone="'.htmlspecialchars($r['telephone'] ?? '',ENT_QUOTES).'" data-ville="'.htmlspecialchars($r['ville'] ?? '',ENT_QUOTES).'" data-prix="'.htmlspecialchars($r['prix'] ?? '',ENT_QUOTES).'" data-nettoyage="'.htmlspecialchars($r['nettoyage'] ?? '',ENT_QUOTES).'" data-statut="'.htmlspecialchars($r['statut'] ?? '',ENT_QUOTES).'" data-client-id="'.htmlspecialchars($r['client_id'] ?? '',ENT_QUOTES).'"';
                            echo '<li class="rdv-item" draggable="true" data-id="'.htmlspecialchars($r['id'] ?? '').'" data-datetime="'. htmlspecialchars($date ?? '') . 'T' . htmlspecialchars($r['heure'] ?? '') . '">';
                            echo '<span class="edit-rdv" tabindex="0" style="cursor:pointer;display:block;" '.$dataEdit.' title="Modifier ou supprimer">';
                            $ligne = '';
                            if (!empty($r['heure'])) {
                                $heure = substr($r['heure'],0,5);
                                $ligne .= '<span class="rdv-heure">'.htmlspecialchars($heure ?? '').'</span> ';
                            }
                            $icone = '';
                            if (!empty($r['nettoyage']) && isset($nettoyageIcons[$r['nettoyage']])) {
                                $icone = $nettoyageIcons[$r['nettoyage']] . ' ';
                            }
                            $ligne .= $icone . htmlspecialchars($r['titre'] ?? '');
                            if ($r['nettoyage']) {
                                $ligne .= ' - <span style="color:#6d4c41;font-weight:normal;">'.htmlspecialchars($r['nettoyage'] ?? '').'</span>';
                            }
                            echo $ligne;
                            if ($r['statut']) {
                                echo '<span class="statut-badge" style="background:'.($statutColors[$r['statut']] ?? '#ccc').';">'.htmlspecialchars($r['statut'] ?? '').'</span>';
                            }
                            echo '</span>';
                            if ($r['ville']) {
                                $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($r['ville'] ?? '');
                                echo ' <a href="'.htmlspecialchars($mapUrl ?? '').'" target="_blank" style="font-size:0.8em;text-decoration:none;color:#4a90e2;font-weight:normal;">🗺️ Voir sur la carte</a>';
                            }
                            echo '</li>';
                        }
                        echo '</ul>';
                    }
                    if (!empty($notes[$date])) {
                         echo '<ul class="note-list">';
                         foreach ($notes[$date] as $n) {
                             $dataEditNote = 'data-date="'.htmlspecialchars($date ?? '',ENT_QUOTES).'" data-id="'.htmlspecialchars($n['id'] ?? '',ENT_QUOTES).'" data-titre="'.htmlspecialchars($n['titre'] ?? '',ENT_QUOTES).'"';
                             echo '<li class="note-item" >';
                             echo '<span>📝 ';
                             echo '<span class="edit-note" tabindex="0" style="cursor:pointer;display:inline;" '.$dataEditNote.' title="Modifier ou supprimer">'.htmlspecialchars($n['titre'] ?? '').'</span>';
                             echo '</span>';
                             echo '<button class="copy-note-btn" onclick="copyToClipboard(\''.htmlspecialchars($n['titre'] ?? '', ENT_QUOTES).'\')">📋</button>';
                             echo '</li>';
                         }
                         echo '</ul>';
                    }
                    echo '</td>';
                }
            }
            echo '</tr>';
        }
        ?>
    </table>
    <div style="max-width:900px;margin:18px auto 0 auto;text-align:center;">
      <b>Légende des couleurs :</b>
      <div style="display:flex;flex-wrap:nowrap;gap:18px;margin-top:8px;align-items:center;justify-content:center;">
        <?php foreach ($nettoyageColors as $type => $color): ?>
          <div style="display:flex;align-items:center;gap:6px;white-space:nowrap;">
            <span style="display:inline-block;width:22px;height:22px;border-radius:4px;background:<?php echo htmlspecialchars($color ?? ''); ?>;border:1px solid #ccc;"></span>
            <span style="font-size:1.2em;"><?php echo isset($nettoyageIcons[$type]) ? htmlspecialchars($nettoyageIcons[$type] ?? '') : ''; ?></span>
            <span><?php echo htmlspecialchars($type ?? ''); ?></span>
          </div>
        <?php endforeach; ?>
        <div style="display:flex;align-items:center;gap:6px;white-space:nowrap;">
          <span style="display:inline-block;width:22px;height:22px;border-radius:4px;background:#bdbdbd;border:1px solid #ccc;"></span>
          <span style="font-size:1.2em;">🇫🇷</span>
          <span>Jour férié</span>
        </div>
        <div style="display:flex;align-items:center;gap:6px;white-space:nowrap;">
          <span style="display:inline-block;width:22px;height:22px;border-radius:4px;background:#1565c0;border:1px solid #ccc;"></span>
          <span style="font-size:1.2em;">🗓️</span>
          <span>Week-end</span>
        </div>
      </div>
    </div>
</div>
<div class="modal-bg" id="modal-bg">
    <div class="modal">
        <button class="close-modal" onclick="closeModal()">×</button>
        <h2 id="modal-title">Ajouter un rendez-vous</h2>
        <form class="ajouter-form" method="post" autocomplete="off" id="modal-form">
            <input type="hidden" name="date" id="modal-date">
            <input type="hidden" name="mois" value="<?php echo htmlspecialchars($mois ?? ''); ?>">
            <input type="hidden" name="annee" value="<?php echo htmlspecialchars($annee ?? ''); ?>">
            <input type="hidden" name="index" id="modal-index">
            <input type="hidden" name="edit_rdv" id="modal-edit">
            <label>Titre<br><input type="text" name="titre" id="modal-titre" required maxlength="50"></label>
            <label>Heure<br><input type="time" name="heure" id="modal-heure"></label>
            <label>Description<br><textarea name="desc" id="modal-desc" rows="2" maxlength="200"></textarea></label>
            <label>Téléphone<br><input type="text" name="telephone" id="modal-telephone" maxlength="30"></label>
            <label>Ville<br><input type="text" name="ville" id="modal-ville" maxlength="100"></label>
            <label>Prix<br><input type="number" name="prix" id="modal-prix" step="0.01" min="0"></label>
            <label>Nettoyage<br>
                <select name="nettoyage" id="modal-nettoyage">
                    <option value="">-- Choisir --</option>
                    <option value="Voitures">Voitures</option>
                    <option value="Canapé">Canapé</option>
                    <option value="Matelas">Matelas</option>
                    <option value="Tapis">Tapis</option>
                    <option value="Moquette">Moquette</option>
                    <option value="Chaises">Chaises</option>
                    <option value="autres">autres</option>
                </select>
            </label>
            <label>Statut<br>
                <select name="statut" id="modal-statut">
                    <option value="À confirmer">À confirmer</option>
                    <option value="Confirmé">Confirmé</option>
                    <option value="Terminé">Terminé</option>
                    <option value="Annulé">Annulé</option>
                    <option value="À recontacter">À recontacter</option>
                </select>
            </label>
            <br><br><label>Client<br>
                <select name="client_id" id="modal-client">
                    <option value="">-- Aucun / Saisie manuelle --</option>
                    <?php
                    foreach ($clients as $client) {
                        echo '<option value="'.htmlspecialchars($client['id'] ?? '').'">'.htmlspecialchars($client['nom'] ?? '').'</option>';
                    }
                    ?>
                </select>
                <button type="button" id="add-client-btn" title="Ajouter un nouveau client">😊</button>
            </label>
            <div style="display:flex;gap:10px;align-items:center;">
                <button type="submit" id="modal-submit">Ajouter</button>
                <button type="button" id="modal-delete" style="display:none;background:#d32f2f;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Supprimer</button>
            </div>
        </form>
    </div>
</div>
<div class="modal-bg" id="note-modal-bg">
    <div class="modal">
        <button class="close-modal" onclick="closeNoteModal()">×</button>
        <h2 id="note-modal-title">Ajouter une note</h2>
        <form class="ajouter-form" method="post" autocomplete="off" id="note-modal-form">
            <input type="hidden" name="is_note" value="1">
            <input type="hidden" name="mois" value="<?php echo htmlspecialchars($mois ?? ''); ?>">
            <input type="hidden" name="annee" value="<?php echo htmlspecialchars($annee ?? ''); ?>">
            <input type="hidden" name="edit_note" id="note-modal-edit">
            <label>Dates (séparées par une virgule)<br>
                <input type="text" name="dates" id="note-modal-dates" required placeholder="AAAA-MM-JJ,AAAA-MM-JJ...">
            </label>
            <label>Titre de la note<br><input type="text" name="titre" id="note-modal-titre" required maxlength="255"></label>
            <div style="display:flex;gap:10px;align-items:center;">
                <button type="submit" id="note-modal-submit">Ajouter</button>
                <button type="button" id="note-modal-delete" style="display:none;background:#d32f2f;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Supprimer</button>
            </div>
        </form>
    </div>
</div>

<form id="move-rdv-form" method="post" style="display:none;">
    <input type="hidden" name="move_rdv_id" id="move-rdv-id">
    <input type="hidden" name="move_rdv_date" id="move-rdv-date">
    <input type="hidden" name="mois" value="<?php echo htmlspecialchars($mois ?? ''); ?>">
    <input type="hidden" name="annee" value="<?php echo htmlspecialchars($annee ?? ''); ?>">
</form>

<form id="add-client-form" method="post" style="display:none;">
    <input type="hidden" name="add_client_from_modal" value="1">
    <input type="hidden" name="client_nom_new" id="client-nom-new">
    <input type="hidden" name="client_tel_new" id="client-tel-new">
    <input type="hidden" name="client_adresse_new" id="client-adresse-new">
    <input type="hidden" name="mois" value="<?php echo htmlspecialchars($mois ?? ''); ?>">
    <input type="hidden" name="annee" value="<?php echo htmlspecialchars($annee ?? ''); ?>">
</form>

<div class="stats-container">
    <h3>Statistiques pour <?php echo htmlspecialchars($moisNoms[$mois] ?? '') . ' ' . htmlspecialchars($annee ?? ''); ?></h3>
    <div class="stats-items">
        <div class="stat-item">
            <div class="stat-label">Nombre de rendez-vous</div>
            <div class="stat-value"><?php echo htmlspecialchars($nbRdvMois ?? ''); ?></div>
        </div>
        <div class="stat-item">
            <div class="stat-label">Chiffre d'affaires total</div>
            <div class="stat-value neon-red"><?php echo htmlspecialchars($totalPrix ?? ''); ?> €</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">Nettoyage le plus demandé</div>
            <div class="stat-value"><?php echo htmlspecialchars($topNettoyage ?? ''); ?></div>
        </div>
    </div>
</div>

<div class="chart-container">
    <h3>Statistiques de l'année <?php echo htmlspecialchars($annee ?? ''); ?></h3>
    <div class="chart-item">
        <h4>Répartition des types de nettoyage (cliquez pour filtrer)</h4>
        <canvas id="nettoyageChart"></canvas>
    </div>
    <div class="chart-item">
        <h4>Chiffre d'affaires par mois</h4>
        <canvas id="caChart"></canvas>
    </div>
    <div class="chart-item">
        <h4>Nombre de rendez-vous par mois</h4>
        <canvas id="rdvChart"></canvas>
    </div>
</div>


<div id="filtered-results-container" class="filtered-results-container">
    <h3 id="filtered-results-title"></h3>
    <ul id="filtered-results-list" style="list-style:none;padding:0;">
        </ul>
</div>

<script>
    // Création d'une carte JS des clients pour un accès rapide
    const clientsData = <?php echo json_encode($clientsData); ?>;
    
    // Ajout de la variable globale pour tous les rendez-vous
    const allRdvData = <?php echo json_encode($rdv); ?>;

    const notificationSound = document.getElementById('notificationSound');
    const notifiedAppointments = new Set();
    function checkAppointments() {
        const now = new Date();
        const appointments = document.querySelectorAll('.rdv-item');
        appointments.forEach(appointment => {
            const appointmentDatetime = new Date(appointment.dataset.datetime);
            const timeDifference = appointmentDatetime.getTime() - now.getTime();
            const minutesDifference = Math.floor(timeDifference / (1000 * 60));
            if (minutesDifference > 0 && minutesDifference <= 5 && !notifiedAppointments.has(appointment.dataset.id)) {
                alert(`Rappel : Rendez-vous dans moins de 5 minutes ! \n${appointment.dataset.titre} à ${appointment.dataset.heure}`);
                notificationSound.play();
                notifiedAppointments.add(appointment.dataset.id);
            }
        });
    }
    document.addEventListener('DOMContentLoaded', function() {
        checkAppointments();
        setInterval(checkAppointments, 60000);
        
        // Initialisation des graphiques Chart.js
        const moisNoms = <?php echo json_encode(array_values($moisNoms)); ?>;
        
        // Graphique de répartition des types de nettoyage
        const nettoyageData = <?php echo json_encode($statsData['rdv_par_type_nettoyage']); ?>;
        // Débogage : Affichez les données dans la console
        console.log('Données pour le graphique de nettoyage:', nettoyageData);
        if (nettoyageData && nettoyageData.length > 0) {
            new Chart(document.getElementById('nettoyageChart'), {
                type: 'pie',
                data: {
                    labels: nettoyageData.map(item => item.nettoyage),
                    datasets: [{
                        data: nettoyageData.map(item => item.count),
                        backgroundColor: ['#90caf9', '#2ecc71', '#fff9c4', '#f8bbd0', '#8bc34a', '#ff9800', '#777'],
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'top' } },
                    onClick: function(e, elements) {
                        if (elements.length > 0) {
                            const clickedElement = elements[0];
                            const label = this.data.labels[clickedElement.index];
                            showFilteredRdv(label);
                        }
                    }
                }
            });
        }
        
        // Graphique du chiffre d'affaires
        const caData = <?php echo json_encode($statsData['ca_par_mois']); ?>;
        // Débogage : Affichez les données dans la console
        console.log('Données pour le graphique de CA:', caData);
        if (caData && caData.length > 0) {
            new Chart(document.getElementById('caChart'), {
                type: 'line',
                data: {
                    labels: moisNoms,
                    datasets: [{
                        label: 'Chiffre d\'affaires (€)',
                        data: caData,
                        borderColor: '#4a90e2',
                        tension: 0.1,
                        fill: false
                    }]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        // Graphique du nombre de rendez-vous
        const rdvData = <?php echo json_encode($statsData['rdv_par_mois']); ?>;
        // Débogage : Affichez les données dans la console
        console.log('Données pour le graphique de rdv:', rdvData);
        if (rdvData && rdvData.length > 0) {
            new Chart(document.getElementById('rdvChart'), {
                type: 'bar',
                data: {
                    labels: moisNoms,
                    datasets: [{
                        label: 'Nombre de rendez-vous',
                        data: rdvData,
                        backgroundColor: '#2ecc71',
                    }]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true } }
                }
            });
        }
    });

// Fonction pour afficher les rendez-vous filtrés
function showFilteredRdv(nettoyageType) {
    const container = document.getElementById('filtered-results-container');
    const title = document.getElementById('filtered-results-title');
    const list = document.getElementById('filtered-results-list');
    
    title.textContent = `Liste des rendez-vous pour : ${nettoyageType}`;
    list.innerHTML = '';
    
    let filteredRdv = [];
    for (const date in allRdvData) {
        allRdvData[date].forEach(rdv => {
            if (rdv.nettoyage === nettoyageType) {
                filteredRdv.push(rdv);
            }
        });
    }
    
    if (filteredRdv.length > 0) {
        filteredRdv.forEach(rdv => {
            const li = document.createElement('li');
            li.style.cssText = 'border-bottom: 1px solid #ddd; padding: 10px 0;';

            // Formater l'heure pour n'afficher que les heures et les minutes
            const heure = rdv.heure ? rdv.heure.substring(0, 5) : 'Heure non spécifiée';
            
            // Créer le lien vers la page de gestion du client si un ID existe
            let clientNameHtml;
            if (rdv.client_id) {
                clientNameHtml = `<a href="clients_gestion.php?id=${rdv.client_id}">${rdv.client_nom || 'Client non spécifié'}</a>`;
            } else {
                clientNameHtml = rdv.client_nom || 'Client non spécifié';
            }
            
            // Créer le lien Google Maps pour l'adresse
            const adresse = rdv.ville || 'Adresse non spécifiée';
            const mapLink = rdv.ville ? `<a href="https://www.google.com/maps/search/?api=1&query=$${encodeURIComponent(rdv.ville)}" target="_blank">${adresse}</a>` : adresse;

            const typeNettoyage = rdv.nettoyage || 'Type de nettoyage non spécifié';
            const prix = rdv.prix ? rdv.prix + ' €' : 'Prix non spécifié';

            let rdvDetails = `
                <strong style="color:#4a90e2;">${rdv.date} - ${heure}</strong> - ${clientNameHtml}
                <br>
                <small>${mapLink} - ${typeNettoyage} - ${prix}</small>
            `;
            li.innerHTML = rdvDetails;
            list.appendChild(li);
        });
    } else {
        list.innerHTML = '<li>Aucun rendez-vous trouvé pour ce type de nettoyage.</li>';
    }
    
    container.style.display = 'block';
    container.scrollIntoView({ behavior: 'smooth' });
}

// Fonctions pour la modale des rendez-vous
function closeModal() {
    document.getElementById('modal-bg').style.display = 'none';
    document.getElementById('modal-title').textContent = 'Ajouter un rendez-vous';
    document.getElementById('modal-submit').textContent = 'Ajouter';
    document.getElementById('modal-edit').value = '';
    document.getElementById('modal-titre').value = '';
    document.getElementById('modal-heure').value = '';
    document.getElementById('modal-desc').value = '';
    document.getElementById('modal-telephone').value = '';
    document.getElementById('modal-ville').value = '';
    document.getElementById('modal-prix').value = '';
    document.getElementById('modal-nettoyage').value = '';
    document.getElementById('modal-statut').value = 'À confirmer';
    document.getElementById('modal-client').value = ''; // Réinitialisation du client_id
    document.getElementById('modal-delete').style.display = 'none';
    var modalIdInput = document.getElementById('modal-id');
    if (modalIdInput) {
        modalIdInput.remove();
    }
}
document.querySelectorAll('.edit-rdv').forEach(function(item) {
    item.onclick = function(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('modal-bg').style.display = 'block';
        document.getElementById('modal-date').value = this.dataset.date;
        document.getElementById('modal-title').textContent = 'Éditer le rendez-vous';
        document.getElementById('modal-submit').textContent = 'Enregistrer';
        document.getElementById('modal-edit').value = '1';
        document.getElementById('modal-titre').value = this.dataset.titre;
        document.getElementById('modal-heure').value = this.dataset.heure;
        document.getElementById('modal-desc').value = this.dataset.desc;
        document.getElementById('modal-telephone').value = this.dataset.telephone || '';
        document.getElementById('modal-ville').value = this.dataset.ville || '';
        document.getElementById('modal-prix').value = this.dataset.prix || '';
        document.getElementById('modal-nettoyage').value = this.dataset.nettoyage || '';
        document.getElementById('modal-statut').value = this.dataset.statut || 'À confirmer';
        document.getElementById('modal-client').value = this.dataset.clientId || ''; // Remplissage du client_id
        document.getElementById('modal-delete').style.display = '';
        if (!document.getElementById('modal-id')) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'id';
            input.id = 'modal-id';
            document.getElementById('modal-form').appendChild(input);
        }
        document.getElementById('modal-id').value = this.dataset.id;
    };
    item.onkeydown = function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            this.click();
        }
    };
});
// Suppression via la modale
document.getElementById('modal-delete').onclick = function() {
    if (confirm('Supprimer ce rendez-vous ?')) {
        var form = document.getElementById('modal-form');
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_rdv';
        input.value = '1';
        form.appendChild(input);
        form.submit();
    }
};
document.querySelectorAll('.ajouter-rdv-btn').forEach(btn => {
    btn.onclick = function(e) {
        e.preventDefault();
        document.getElementById('modal-bg').style.display = 'block';
        document.getElementById('modal-date').value = this.dataset.date;
        document.getElementById('modal-title').textContent = 'Ajouter un rendez-vous';
        document.getElementById('modal-submit').textContent = 'Ajouter';
        document.getElementById('modal-edit').value = '';
        document.getElementById('modal-titre').value = '';
        document.getElementById('modal-heure').value = '';
        document.getElementById('modal-desc').value = '';
        document.getElementById('modal-telephone').value = '';
        document.getElementById('modal-ville').value = '';
        document.getElementById('modal-prix').value = '';
        document.getElementById('modal-nettoyage').value = '';
        document.getElementById('modal-statut').value = 'À confirmer';
        document.getElementById('modal-client').value = '';
        document.getElementById('modal-delete').style.display = 'none';
        var modalIdInput = document.getElementById('modal-id');
        if (modalIdInput) {
            modalIdInput.remove();
        }
    };
});
document.getElementById('modal-bg').onclick = function(e) {
    if (e.target === this) {
        closeModal();
    }
};

document.getElementById('add-client-btn').onclick = function() {
    const newClientName = prompt("Entrez le nom du nouveau client :");
    if (newClientName) {
        const newClientTel = prompt("Entrez le numéro de téléphone (optionnel) :");
        const newClientAdresse = prompt("Entrez l'adresse (optionnel) :");
        document.getElementById('client-nom-new').value = newClientName;
        document.getElementById('client-tel-new').value = newClientTel;
        document.getElementById('client-adresse-new').value = newClientAdresse;
        document.getElementById('add-client-form').submit();
    }
};

// --- NOUVEAU CODE : Remplissage des champs lors de la sélection d'un client ---
document.getElementById('modal-client').addEventListener('change', function() {
    const clientId = this.value;
    if (clientId) {
        const client = clientsData[clientId];
        if (client) {
            document.getElementById('modal-titre').value = client.nom || '';
            document.getElementById('modal-telephone').value = client.telephone || '';
            document.getElementById('modal-ville').value = client.adresse || ''; // Le champ "adresse" du client est utilisé pour le champ "ville" du rendez-vous
        }
    } else {
        // Si "Aucun" est sélectionné, on vide les champs
        document.getElementById('modal-titre').value = '';
        document.getElementById('modal-telephone').value = '';
        document.getElementById('modal-ville').value = '';
    }
});
// --- FIN DU NOUVEAU CODE ---

// Fonctions pour la modale des notes
function closeNoteModal() {
    document.getElementById('note-modal-bg').style.display = 'none';
    document.getElementById('note-modal-title').textContent = 'Ajouter une note';
    document.getElementById('note-modal-submit').textContent = 'Ajouter';
    document.getElementById('note-modal-edit').value = '';
    document.getElementById('note-modal-titre').value = '';
    document.getElementById('note-modal-dates').value = ''; // Ajouté pour vider le champ
    document.getElementById('note-modal-delete').style.display = 'none';
    var noteModalIdInput = document.getElementById('note-modal-id');
    if (noteModalIdInput) {
            noteModalIdInput.remove();
    }
}
document.querySelectorAll('.ajouter-note-btn').forEach(btn => {
    btn.onclick = function(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('note-modal-bg').style.display = 'block';
        document.getElementById('note-modal-dates').value = this.dataset.date; // Rempli avec la date du jour cliqué
        document.getElementById('note-modal-title').textContent = 'Ajouter une note';
        document.getElementById('note-modal-submit').textContent = 'Ajouter';
        document.getElementById('note-modal-edit').value = '';
        document.getElementById('note-modal-titre').value = '';
        document.getElementById('note-modal-delete').style.display = 'none';
        var noteModalIdInput = document.getElementById('note-modal-id');
        if (noteModalIdInput) {
            noteModalIdInput.remove();
        }
    };
});
document.querySelectorAll('.edit-note').forEach(function(item) {
    item.onclick = function(e) {
        e.preventDefault();
        e.stopPropagation();
        document.getElementById('note-modal-bg').style.display = 'block';
        document.getElementById('note-modal-dates').value = this.dataset.date; // Rempli avec la date de la note existante
        document.getElementById('note-modal-title').textContent = 'Éditer la note';
        document.getElementById('note-modal-submit').textContent = 'Enregistrer';
        document.getElementById('note-modal-edit').value = '1';
        document.getElementById('note-modal-titre').value = this.dataset.titre;
        document.getElementById('note-modal-delete').style.display = '';
        if (!document.getElementById('note-modal-id')) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'id';
            input.id = 'note-modal-id';
            document.getElementById('note-modal-form').appendChild(input);
        }
        document.getElementById('note-modal-id').value = this.dataset.id;
    };
    item.onkeydown = function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            this.click();
        }
    };
});
document.getElementById('note-modal-bg').onclick = function(e) {
    if (e.target === this) {
        closeNoteModal();
    }
};
document.getElementById('note-modal-delete').onclick = function() {
    if (confirm('Supprimer cette note ?')) {
        var form = document.getElementById('note-modal-form');
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'delete_note';
        input.value = '1';
        form.appendChild(input);
        form.submit();
    }
};

// Fonction de copie du titre d'une note
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert("Titre de la note copié !");
    }, function() {
        alert("Erreur lors de la copie.");
    });
}


document.addEventListener('DOMContentLoaded', function() {
    let dragged;
    document.addEventListener('dragstart', function(event) {
        if (event.target.classList.contains('rdv-item')) {
            dragged = event.target;
            event.dataTransfer.setData('text/plain', event.target.dataset.id);
            event.target.style.opacity = .5;
        }
    }, false);
    document.addEventListener('dragend', function(event) {
        if (event.target.classList.contains('rdv-item')) {
            event.target.style.opacity = '';
        }
    }, false);
    document.addEventListener('dragover', function(event) {
        event.preventDefault();
    }, false);
    document.addEventListener('drop', function(event) {
        event.preventDefault();
        const droppedElement = event.target.closest('.cal-td');
        if (droppedElement && dragged) {
            const rdvId = dragged.dataset.id;
            const newDate = droppedElement.dataset.date;
            const form = document.getElementById('move-rdv-form');
            if (form && rdvId && newDate) {
                document.getElementById('move-rdv-id').value = rdvId;
                document.getElementById('move-rdv-date').value = newDate;
                form.submit();
            }
        }
    }, false);
});
</script>
</body>
</html>