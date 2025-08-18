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
    echo json_encode(['status' => 'error', 'message' => 'Erreur de connexion à la base de données']);
    exit;
}

header('Content-Type: application/json');

// --- Fonction pour récupérer TOUS les créneaux et rendez-vous pour le calendrier ---
function getAllEventsForCalendar($pdo) {
    $stmt = $pdo->query('SELECT c.id, c.date, c.heure_debut, c.heure_fin, c.disponible, r.titre, r.nom AS client_nom FROM creneaux c LEFT JOIN rdv r ON c.rdv_id = r.id');
    $events_data = $stmt->fetchAll();
    
    $events = [];
    foreach ($events_data as $event) {
        if ($event['disponible'] == 1) {
            // Créneau libre (en vert)
            $events[] = [
                'id' => $event['id'],
                'title' => 'Créneau libre',
                'start' => $event['date'] . 'T' . $event['heure_debut'],
                'end' => $event['date'] . 'T' . $event['heure_fin'],
                'color' => '#2ecc71'
            ];
        } else {
            // Créneau réservé (en rouge)
            $events[] = [
                'id' => $event['id'],
                'title' => 'Rdv: ' . htmlspecialchars($event['titre']),
                'start' => $event['date'] . 'T' . $event['heure_debut'],
                'end' => $event['date'] . 'T' . $event['heure_fin'],
                'color' => '#e74c3c'
            ];
        }
    }
    return $events;
}

// --- Fonctions d'ajout et de suppression de créneaux (les mêmes que précédemment) ---
function addCreneaux($pdo, $data) {
    $date = $data['date'];
    $heure_debut = $data['heure_debut'];
    $heure_fin = $data['heure_fin'];
    $duree = (int)$data['duree'];
    if ($duree <= 0 || !$date || !$heure_debut || !$heure_fin) {
        return ['status' => 'error', 'message' => 'Données invalides.'];
    }
    $current_time = new DateTime($heure_debut);
    $end_time = new DateTime($heure_fin);
    $interval = new DateInterval("PT{$duree}M");
    $stmt = $pdo->prepare('INSERT INTO creneaux (date, heure_debut, heure_fin) VALUES (?, ?, ?)');
    $count = 0;
    while ($current_time < $end_time) {
        $next_time = clone $current_time;
        $next_time->add($interval);
        if ($next_time > $end_time) {
            break;
        }
        $stmt->execute([$date, $current_time->format('H:i:s'), $next_time->format('H:i:s')]);
        $current_time = $next_time;
        $count++;
    }
    return ['status' => 'success', 'message' => "{$count} créneaux ajoutés."];
}

function deleteCreneau($pdo, $data) {
    $id = (int)$data['id'];
    if (!$id) {
        return ['status' => 'error', 'message' => 'ID de créneau invalide.'];
    }
    $stmt = $pdo->prepare('DELETE FROM creneaux WHERE id = ?');
    $stmt->execute([$id]);
    return ['status' => 'success', 'message' => 'Créneau supprimé !'];
}

function getCreneauxByDate($pdo, $date) {
    $stmt = $pdo->prepare('SELECT c.id, c.heure_debut, c.heure_fin, c.disponible, r.titre FROM creneaux c LEFT JOIN rdv r ON c.rdv_id = r.id WHERE c.date = ? ORDER BY c.heure_debut');
    $stmt->execute([$date]);
    return $stmt->fetchAll();
}

// --- Routeur de l'API ---
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true);
$action = isset($_GET['action']) ? $_GET['action'] : (isset($data['action']) ? $data['action'] : '');

switch ($action) {
    case 'add_creneaux':
        if ($method === 'POST') {
            echo json_encode(addCreneaux($pdo, $data));
        }
        break;
    case 'delete_creneau':
        if ($method === 'POST') {
            echo json_encode(deleteCreneau($pdo, $data));
        }
        break;
    case 'get_all_events':
        if ($method === 'GET') {
            echo json_encode(getAllEventsForCalendar($pdo));
        }
        break;
    case 'get_creneaux_by_date':
        if ($method === 'GET' && isset($_GET['date'])) {
            echo json_encode(getCreneauxByDate($pdo, $_GET['date']));
        }
        break;
    default:
        echo json_encode(['status' => 'error', 'message' => 'Action non supportée.']);
        break;
}