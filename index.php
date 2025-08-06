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
if (!isset($_SESSION['auth']) || $_SESSION['auth'] !== true) {
    $error = '';
    if (isset($_POST['login_pw'])) {
        if ($_POST['login_pw'] === 'microsoft') {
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
    $stmt = $pdo->query('SELECT * FROM rdv ORDER BY date, heure');
    $rdv = [];
    foreach ($stmt as $row) {
        $rdv[$row['date']][] = [
            'id' => $row['id'],
            'titre' => $row['titre'],
            'heure' => $row['heure'],
            'description' => $row['description'], // Changed from 'desc' to 'description'
            'telephone' => $row['telephone'],
            'ville' => $row['ville'],
            'prix' => $row['prix'],
            'nettoyage' => $row['nettoyage']
        ];
    }
    return $rdv;
}
function getRdvByDate($pdo, $date) {
    $stmt = $pdo->prepare('SELECT * FROM rdv WHERE date = ? ORDER BY heure');
    $stmt->execute([$date]);
    return $stmt->fetchAll();
}
function addRdv($pdo, $date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage) {
    $stmt = $pdo->prepare('INSERT INTO rdv (date, heure, titre, description, telephone, ville, prix, nettoyage) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage]);
}
function updateRdv($pdo, $id, $date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage) {
    $stmt = $pdo->prepare('UPDATE rdv SET date=?, heure=?, titre=?, description=?, telephone=?, ville=?, prix=?, nettoyage=? WHERE id=?');
    $stmt->execute([$date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage, $id]);
}
function deleteRdv($pdo, $id) {
    $stmt = $pdo->prepare('DELETE FROM rdv WHERE id=?');
    $stmt->execute([$id]);
}

// --- Gestion des ajouts/édition/suppression ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_rdv'], $_POST['id'])) {
    deleteRdv($pdo, (int)$_POST['id']);
    header('Location: ?mois=' . ($_POST['mois'] ?? date('n')) . '&annee=' . ($_POST['annee'] ?? date('Y')));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['date'], $_POST['titre']) && !isset($_POST['delete_rdv'])) {
    $date = $_POST['date'];
    $titre = trim($_POST['titre']);
    $heure = trim($_POST['heure'] ?? '');
    $desc = trim($_POST['desc'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $ville = trim($_POST['ville'] ?? '');
    $prix = trim($_POST['prix'] ?? '');
    $nettoyage = trim($_POST['nettoyage'] ?? '');
    if ($titre) {
        if (isset($_POST['edit_rdv']) && isset($_POST['id'])) {
            updateRdv($pdo, (int)$_POST['id'], $date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage);
        } else {
            addRdv($pdo, $date, $heure, $titre, $desc, $telephone, $ville, $prix, $nettoyage);
        }
    }
    header('Location: ?mois=' . ($_POST['mois'] ?? date('n')) . '&annee=' . ($_POST['annee'] ?? date('Y')));
    exit;
}

// --- Gestion du drag & drop pour déplacer un rendez-vous ---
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
$premierJour = mktime(0,0,0,$mois,1,$annee);
$nbJours = date('t', $premierJour);
$decalage = date('N', $premierJour) - 1; // 0 = lundi, 6 = dimanche

// --- Jours fériés français ---
function getFrenchHolidays($annee) {
    // Calcul de Pâques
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
    'Voitures' => '#90caf9',   // Bleu clair
    'Canapé' => '#2ecc71',     // Vert émeraude
    'Matelas' => '#fff9c4',    // Jaune clair
    'Tapis' => '#fff9c4',      // Jaune clair
    'Moquette' => '#f8bbd0',   // Rose clair
    'Chaises' => '#f8bbd0',    // Rose clair
    'autres' => '#8bc34a'      // Vert pomme
];

// --- Export TXT de tous les rendez-vous depuis la base ---
if (isset($_GET['export_txt'])) {
    header('Content-Type: text/plain');
    header('Content-Disposition: attachment; filename="agenda_rdv.txt"');
    $rdv = getRdvAll($pdo);
    $joursSemaine = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
    $moisNoms = [1=>'Janvier','Février','Mars','Avril','Mai','Juin','Juillet','Août','Septembre','Octobre','Novembre','Décembre'];
    // Déterminer le mois et l'année affichés
    $moisExport = isset($_GET['mois']) ? (int)$_GET['mois'] : date('n');
    $anneeExport = isset($_GET['annee']) ? (int)$_GET['annee'] : date('Y');
    $moisNomExport = $moisNoms[$moisExport];
    $txt = "Bonjour Jérôme, voici tes rdv du mois de $moisNomExport $anneeExport\n\n";
    ksort($rdv);
    foreach ($rdv as $date => $list) {
        $ts = strtotime($date);
        $moisRdv = (int)date('n', $ts);
        $anneeRdv = (int)date('Y', $ts);
        if ($moisRdv !== $moisExport || $anneeRdv !== $anneeExport) continue; // N'exporter que les rdv du mois et de l'année affichés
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
            $txt .= trim($ligne)."\n";
            $txt .= str_repeat('-', 38)."\n";
        }
    }
    echo $txt;
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Agenda mensuel</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6fa; margin: 0; padding: 0; min-height: 100vh; }
        .agenda-container { max-width: 1500px; margin: 30px auto; background: #fff; border-radius: 10px; box-shadow: 0 2px 8px #0001; padding: 20px; overflow-x: auto; }
        h1 { text-align: center; margin-bottom: 10px; }
        .mois-select { text-align: center; margin-bottom: 20px; }
        .mois-select select, .mois-select button { font-size: 1em; padding: 5px 10px; margin: 0 2px; }
        table.calendrier { width: 100%; min-width: 900px; border-collapse: collapse; background: #f9fbfd; }
        table.calendrier th { height: 32px; text-align: center; vertical-align: middle; border: 1px solid #90caf9; position: relative; font-size: 0.92em; background: #eaf0f6; font-weight: bold; }
        .calendrier th:first-child { width: 38px !important; min-width: 38px !important; max-width: 38px !important; }
        table.calendrier td { width: 180px; min-width: 180px; height: 170px; text-align: left; vertical-align: top; border: 1px solid #90caf9; position: relative; font-size: 1.18em; }
        table.calendrier th { background: #eaf0f6; font-weight: bold; text-align: center; }
        .jour-num { font-weight: bold; display: inline-block; margin: 4px 0 2px 4px; }
        .ajouter-btn { position: absolute; top: 4px; right: 4px; background: #4a90e2; color: #fff; border: none; border-radius: 50%; width: 22px; height: 22px; font-size: 16px; cursor: pointer; }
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
        .modal { background: #fff; border-radius: 8px; max-width: 350px; margin: 100px auto; padding: 20px; position: relative; box-shadow: 0 2px 10px #0002; }
        .modal h2 { margin-top: 0; }
        .close-modal { position: absolute; top: 8px; right: 12px; background: none; border: none; font-size: 1.3em; cursor: pointer; color: #888; }
        .ajouter-form input, .ajouter-form textarea { width: 100%; margin-bottom: 8px; padding: 6px; border: 1px solid #cfd8dc; border-radius: 4px; }
        .ajouter-form button[type=submit] { background: #4a90e2; color: #fff; border: none; padding: 8px 16px; border-radius: 4px; cursor: pointer; }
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
            position: absolute;
            top: 4px;
            left: 4px;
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
            background: #e3f0ff;
        }
        .rdv-list li {
            display: block;
            margin-bottom: 2px;
        }
    </style>
</head>
<body>
<div class="agenda-container">
    <form method="get" class="search-form" style="text-align:center; margin-bottom:18px;">
        <span style="font-size:1.2em;vertical-align:middle;">🔍</span>
        <input type="text" name="recherche" placeholder="Rechercher un rendez-vous (mot-clé ou date AAAA-MM-JJ)" value="<?php echo isset($_GET['recherche']) ? htmlspecialchars($_GET['recherche']) : ''; ?>" style="width:320px;max-width:90%;padding:6px 10px;border:1px solid #b0c4de;border-radius:4px;font-size:1em;">
        <button type="submit" style="padding:6px 16px; background:#4a90e2; color:#fff; border:none; border-radius:4px; font-size:1em; cursor:pointer;">Rechercher</button>
    </form>
    <?php
    if (!empty($_GET['recherche'])) {
        $q = mb_strtolower(trim($_GET['recherche']));
        $results = [];
        foreach ($rdv as $date => $list) {
            foreach ($list as $idx => $r) {
                $txt = mb_strtolower($r['titre'].' '.$r['description'].' '.$r['heure'].' '.$date); // Changed from $r['desc'] to $r['description']
                if (strpos($txt, $q) !== false) {
                    $results[] = [
                        'date' => $date,
                        'heure' => $r['heure'],
                        'titre' => $r['titre'],
                        'desc' => $r['description'], // Changed from $r['desc'] to $r['description']
                        'idx' => $idx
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
                echo '<b>'.$res['date'].'</b>';
                if ($res['heure']) echo ' <span style="color:#4a90e2">'.$res['heure'].'</span>';
                $dataEdit = 'data-date="'.$res['date'].'" data-idx="'.$res['idx'].'" data-titre="'.htmlspecialchars($res['titre'],ENT_QUOTES).'" data-heure="'.htmlspecialchars($res['heure'],ENT_QUOTES).'" data-desc="'.htmlspecialchars($res['desc'],ENT_QUOTES).'"';
                echo ' <span class="rdv-item edit-rdv" tabindex="0" style="cursor:pointer;display:inline-block;" '.$dataEdit.' title="Modifier ou supprimer">'.$res['titre'].'</span>';
                if ($res['desc']) echo '<br><small>'.nl2br(htmlspecialchars($res['desc'])).'</small>';
                echo '</li>';
            }
            echo '</ul>';
        } else {
            echo '<span style="color:#888">Aucun résultat.</span>';
        }
        echo '</div>';
    }
    ?>
    <h1 style="display:flex;align-items:center;justify-content:center;gap:18px;"><span style="font-size:1.3em;">📅</span> Agenda mensuel
        <a href="?export_txt=1&mois=<?php echo $mois; ?>&annee=<?php echo $annee; ?>" style="font-size:0.7em;padding:6px 16px;background:#4a90e2;color:#fff;border-radius:5px;margin-left:10px;text-decoration:none;">Télécharger tout (.txt)</a>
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
        <a href="?mois=<?php echo $moisPrec; ?>&annee=<?php echo $anneePrec; ?>" class="nav-btn" title="Mois précédent">&#8592;</a>
        <select name="mois">
            <?php foreach ($moisNoms as $i=>$nom) echo '<option value="'.$i.'"'.($i==$mois?' selected':'').'>'.$nom.'</option>'; ?>
        </select>
        <select name="annee">
            <?php for ($y = date('Y')-3; $y <= date('Y')+3; $y++) echo '<option value="'.$y.'"'.($y==$annee?' selected':'').'>'.$y.'</option>'; ?>
        </select>
        <button type="submit">Aller</button>
        <a href="?mois=<?php echo $moisSuiv; ?>&annee=<?php echo $anneeSuiv; ?>" class="nav-btn" title="Mois suivant">&#8594;</a>
        <a href="?mois=<?php echo date('n'); ?>&annee=<?php echo date('Y'); ?>" class="nav-btn today-btn" title="Aujourd'hui">Aujourd'hui</a>
    </form>
    <?php
    // Afficher la somme totale du champ prix pour le mois affiché
    $dateStart = sprintf('%04d-%02d-01', $annee, $mois);
    $dateEnd = sprintf('%04d-%02d-%02d', $annee, $mois, $nbJours);
    $stmt = $pdo->prepare('SELECT SUM(prix) as total FROM rdv WHERE date >= ? AND date <= ?');
    $stmt->execute([$dateStart, $dateEnd]);
    $row = $stmt->fetch();
    $totalPrix = $row && $row['total'] !== null ? number_format($row['total'], 2, ',', ' ') : '0.00';
    echo '<div style="text-align:center;font-size:1.1em;margin-bottom:10px;">Somme totale des nettoyage pour ce mois-ci : <b>'.$totalPrix.' €</b></div>';
    ?>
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
            echo '<th>'.$numSemaine.'</th>';
            for ($j=0; $j<7; $j++) {
                $cell = $l * 7 + $j;
                $jour = $cell - $decalage + 1;
                if ($cell < $decalage || $jour < 1 || $jour > $nbJours) {
                    echo '<td></td>';
                } else {
                    $date = sprintf('%04d-%02d-%02d', $annee, $mois, $jour);
                    // Couleur beige pour samedi/dimanche, rose pour jour férié
                    $style = '';
                    $isFerie = isset($joursFeries[$date]);
                    if ($isFerie) {
                        $style = 'background:#bdbdbd;';
                    } elseif (!empty($rdv[$date]) && !empty($rdv[$date][0]['nettoyage']) && isset($nettoyageColors[$rdv[$date][0]['nettoyage']])) {
                        $style = 'background:' . $nettoyageColors[$rdv[$date][0]['nettoyage']] . ';';
                    } elseif ($j == 5 || $j == 6) { // 5 = samedi, 6 = dimanche
                        $style = 'background:#1565c0;';
                    }
                    echo '<td class="cal-td" data-date="'.$date.'"'.($style ? ' style="'.$style.'"' : '').'>';
                    echo '<span class="jour-num">'.$jour.'</span>';
                    if ($isFerie) echo '<br><span style="color:#d32f2f;font-size:0.95em;font-weight:bold">'.$joursFeries[$date].'</span>';
                    echo '<button class="ajouter-btn" data-date="'.$date.'" title="Ajouter un rendez-vous">+</button>';
                    if (!empty($rdv[$date])) {
                        echo '<span class="rdv-badge">'.count($rdv[$date]).'</span>';
                        echo '<ul class="rdv-list">';
                        foreach ($rdv[$date] as $r) {
                            $dataEdit = 'data-date="'.$date.'" data-id="'.$r['id'].'" data-titre="'.htmlspecialchars($r['titre'],ENT_QUOTES).'" data-heure="'.htmlspecialchars($r['heure'],ENT_QUOTES).'" data-desc="'.htmlspecialchars($r['description'],ENT_QUOTES).'" data-telephone="'.htmlspecialchars($r['telephone'],ENT_QUOTES).'" data-ville="'.htmlspecialchars($r['ville'],ENT_QUOTES).'" data-prix="'.htmlspecialchars($r['prix'],ENT_QUOTES).'" data-nettoyage="'.htmlspecialchars($r['nettoyage'],ENT_QUOTES).'"';
                            echo '<li class="rdv-item edit-rdv" tabindex="0" style="cursor:pointer;" '.$dataEdit.' title="Modifier ou supprimer" draggable="true" data-id="'.$r['id'].'">';
                            $ligne = '';
                            if ($r['heure']) {
                                $heure = substr($r['heure'],0,5);
                                $ligne .= '<span class="rdv-heure">'.$heure.'</span> ';
                            }
                            $icone = '';
                            if (!empty($r['nettoyage']) && isset($nettoyageIcons[$r['nettoyage']])) {
                                $icone = $nettoyageIcons[$r['nettoyage']] . ' ';
                            }
                            $ligne .= $icone . htmlspecialchars($r['titre']);
                            if ($r['nettoyage']) {
                                $ligne .= ' - <span style="color:#6d4c41;font-weight:normal;">'.htmlspecialchars($r['nettoyage']).'</span>';
                            }
                            if ($r['ville']) {
                                $ligne .= ' - <span style="color:#1976d2;font-weight:normal;">'.htmlspecialchars($r['ville']).'</span>';
                            }
                            if ($r['prix'] !== null && $r['prix'] !== '') {
                                $ligne .= ' - <span style="color:#388e3c;font-weight:normal;">'.htmlspecialchars($r['prix']).' €</span>';
                            }
                            echo $ligne;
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
    <!-- Légende des couleurs de nettoyage -->
    <div style="max-width:900px;margin:18px auto 0 auto;text-align:center;">
      <b>Légende des couleurs&nbsp;:</b>
      <div style="display:flex;flex-wrap:nowrap;gap:18px;margin-top:8px;align-items:center;justify-content:center;">
        <?php foreach ($nettoyageColors as $type => $color): ?>
          <div style="display:flex;align-items:center;gap:6px;white-space:nowrap;">
            <span style="display:inline-block;width:22px;height:22px;border-radius:4px;background:<?php echo $color; ?>;border:1px solid #ccc;"></span>
            <span style="font-size:1.2em;"><?php echo isset($nettoyageIcons[$type]) ? $nettoyageIcons[$type] : ''; ?></span>
            <span><?php echo htmlspecialchars($type); ?></span>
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
        <button class="close-modal" onclick="closeModal()">&times;</button>
        <h2 id="modal-title">Ajouter un rendez-vous</h2>
        <form class="ajouter-form" method="post" autocomplete="off" id="modal-form">
            <input type="hidden" name="date" id="modal-date">
            <input type="hidden" name="mois" value="<?php echo $mois; ?>">
            <input type="hidden" name="annee" value="<?php echo $annee; ?>">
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
            <div style="display:flex;gap:10px;align-items:center;">
                <button type="submit" id="modal-submit">Ajouter</button>
                <button type="button" id="modal-delete" style="display:none;background:#d32f2f;color:#fff;border:none;padding:8px 16px;border-radius:4px;cursor:pointer;">Supprimer</button>
            </div>
        </form>
    </div>
</div>
<form id="move-rdv-form" method="post" style="display:none;">
    <input type="hidden" name="move_rdv_id" id="move-rdv-id">
    <input type="hidden" name="move_rdv_date" id="move-rdv-date">
    <input type="hidden" name="mois" value="<?php echo $mois; ?>">
    <input type="hidden" name="annee" value="<?php echo $annee; ?>">
</form>
<script>
function closeModal() {
    document.getElementById('modal-bg').style.display = 'none';
    document.getElementById('modal-title').textContent = 'Ajouter un rendez-vous';
    document.getElementById('modal-submit').textContent = 'Ajouter';
    document.getElementById('modal-edit').value = '';
    document.getElementById('modal-index').value = '';
    document.getElementById('modal-titre').value = '';
    document.getElementById('modal-heure').value = '';
    document.getElementById('modal-desc').value = '';
    document.getElementById('modal-delete').style.display = 'none';
}
document.querySelectorAll('.edit-rdv').forEach(function(item) {
    item.onclick = function(e) {
        e.preventDefault();
        document.getElementById('modal-bg').style.display = 'block';
        document.getElementById('modal-date').value = this.dataset.date;
        document.getElementById('modal-title').textContent = 'Éditer le rendez-vous';
        document.getElementById('modal-submit').textContent = 'Enregistrer';
        document.getElementById('modal-edit').value = '1';
        document.getElementById('modal-index').value = '';
        document.getElementById('modal-titre').value = this.dataset.titre;
        document.getElementById('modal-heure').value = this.dataset.heure;
        document.getElementById('modal-desc').value = this.dataset.desc;
        document.getElementById('modal-telephone').value = this.dataset.telephone || '';
        document.getElementById('modal-ville').value = this.dataset.ville || '';
        document.getElementById('modal-prix').value = this.dataset.prix || '';
        document.getElementById('modal-nettoyage').value = this.dataset.nettoyage || '';
        document.getElementById('modal-delete').style.display = '';
        // Remettre les name pour l'édition
        document.getElementById('modal-edit').setAttribute('name', 'edit_rdv');
        document.getElementById('modal-index').removeAttribute('name');
        // Ajout id pour édition
        document.getElementById('modal-index').value = '';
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
document.querySelectorAll('.ajouter-btn').forEach(btn => {
    btn.onclick = function(e) {
        e.preventDefault();
        document.getElementById('modal-bg').style.display = 'block';
        document.getElementById('modal-date').value = this.dataset.date;
        document.getElementById('modal-title').textContent = 'Ajouter un rendez-vous';
        document.getElementById('modal-submit').textContent = 'Ajouter';
        document.getElementById('modal-edit').value = '';
        document.getElementById('modal-index').value = '';
        document.getElementById('modal-titre').value = '';
        document.getElementById('modal-heure').value = '';
        document.getElementById('modal-desc').value = '';
        document.getElementById('modal-telephone').value = '';
        document.getElementById('modal-ville').value = '';
        document.getElementById('modal-prix').value = '';
        document.getElementById('modal-nettoyage').value = '';
        document.getElementById('modal-delete').style.display = 'none';
        // Supprimer les champs edit_rdv et index du DOM si présents (évite tout bug d'écrasement)
        document.getElementById('modal-edit').removeAttribute('name');
        document.getElementById('modal-index').removeAttribute('name');
    };
});
document.getElementById('modal-bg').onclick = function(e) {
    if (e.target === this) closeModal();
};
// Drag & drop rendez-vous
let draggedRdvId = null;
document.querySelectorAll('.rdv-item').forEach(item => {
    item.addEventListener('dragstart', function(e) {
        draggedRdvId = this.dataset.id;
        e.dataTransfer.effectAllowed = 'move';
        this.style.opacity = '0.5';
    });
    item.addEventListener('dragend', function(e) {
        this.style.opacity = '';
    });
});
document.querySelectorAll('.cal-td').forEach(td => {
    td.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.style.background = '#cce5ff';
    });
    td.addEventListener('dragleave', function(e) {
        this.style.background = '';
    });
    td.addEventListener('drop', function(e) {
        e.preventDefault();
        this.style.background = '';
        if (draggedRdvId) {
            document.getElementById('move-rdv-id').value = draggedRdvId;
            document.getElementById('move-rdv-date').value = this.dataset.date;
            document.getElementById('move-rdv-form').submit();
        }
    });
});
</script>
</body>
</html> 