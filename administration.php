<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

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
    die('Erreur de connexion à la base de données : ' . $e->getMessage());
}

// Récupérer la liste des services
$stmt_services = $pdo->query('SELECT * FROM services ORDER BY nom');
$services = $stmt_services->fetchAll();

// --- Fonctions pour la gestion des créneaux ---
function addCreneaux($pdo, $dates, $heure_debut, $heure_fin, $selected_services) {
    $duree = 120; // Durée par défaut des créneaux en minutes
    $stmt_creneau = $pdo->prepare('INSERT INTO creneaux (date, heure_debut, heure_fin, disponible) VALUES (?, ?, ?, 1)');
    $stmt_service = $pdo->prepare('INSERT INTO creneau_services (creneau_id, service_id) VALUES (?, ?)');

    foreach ($dates as $date) {
        $current_time = new DateTime($heure_debut);
        $end_time = new DateTime($heure_fin);
        $interval = new DateInterval("PT{$duree}M");

        while ($current_time < $end_time) {
            $next_time = clone $current_time;
            $next_time->add($interval);
            if ($next_time > $end_time) {
                break;
            }

            $stmt_creneau->execute([
                $date,
                $current_time->format('H:i:s'),
                $next_time->format('H:i:s')
            ]);
            $creneau_id = $pdo->lastInsertId();

            if (!empty($selected_services)) {
                foreach ($selected_services as $service_id) {
                    $stmt_service->execute([$creneau_id, $service_id]);
                }
            }
            $current_time = $next_time;
        }
    }
}

function deleteCreneau($pdo, $id) {
    $pdo->prepare('DELETE FROM creneaux WHERE id = ?')->execute([$id]);
}

// --- Traitement du formulaire ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_creneaux'])) {
        $dates = explode(',', $_POST['dates']);
        $dates = array_map('trim', $dates);
        $heure_debut = $_POST['heure_debut'];
        $heure_fin = $_POST['heure_fin'];
        $selected_services = $_POST['services'] ?? [];
        addCreneaux($pdo, $dates, $heure_debut, $heure_fin, $selected_services);
        header('Location: administration.php');
        exit;
    }
    if (isset($_POST['delete_creneau'])) {
        deleteCreneau($pdo, (int)$_POST['id']);
        header('Location: administration.php');
        exit;
    }
}

// --- Récupération de tous les créneaux DISPONIBLES ---
$stmt = $pdo->query('
    SELECT 
        c.id, 
        c.date, 
        c.heure_debut, 
        c.heure_fin, 
        GROUP_CONCAT(s.nom SEPARATOR ", ") AS services_noms
    FROM creneaux c 
    LEFT JOIN creneau_services cs ON c.id = cs.creneau_id
    LEFT JOIN services s ON cs.service_id = s.id
    WHERE c.rdv_id IS NULL
    GROUP BY c.id
    ORDER BY c.date, c.heure_debut
');
$all_creneaux = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administration des créneaux</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/5.11.3/main.min.css">
    <style>
        :root {
            --primary-color: #648DF5;
            --secondary-color: #f39c12;
            --danger-color: #d32f2f;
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
            display: grid;
            grid-template-columns: 1fr;
            gap: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }
        @media (min-width: 768px) {
            .container {
                grid-template-columns: 2fr 1fr;
            }
        }
        .panel {
            background: var(--card-background);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px var(--shadow-color);
            height: fit-content;
        }
        h1, h2 {
            text-align: center;
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 20px;
        }
        h1 { font-size: 2.5em; }
        h2 { font-size: 1.8em; }
        .form-section {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        input, select, button, .button-link {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #ddd;
            box-sizing: border-box;
            font-size: 1em;
        }
        button, .button-link {
            background: var(--primary-color);
            color: #fff;
            border: none;
            cursor: pointer;
            transition: background 0.3s ease;
            text-align: center;
            text-decoration: none;
            display: block;
        }
        button:hover, .button-link:hover {
            background: #4a6fe0;
        }
        .delete-btn { background: var(--danger-color); }
        .delete-btn:hover { background: #c0392b; }
        .edit-btn { background: var(--secondary-color); }
        .edit-btn:hover { background: #e67e22; }
        .services-group {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 10px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        .services-group-title {
            width: 100%;
            font-weight: 600;
            color: var(--primary-color);
        }
        .services-group-item {
            display: flex;
            align-items: center;
            white-space: nowrap;
        }
        .services-group-item label {
            margin-left: 5px;
            font-weight: 400;
            color: var(--text-color);
        }
        .creneaux-list-container {
            max-height: 70vh;
            overflow-y: auto;
            margin-top: 20px;
        }
        #creneaux-list {
            list-style: none;
            padding: 0;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        #creneaux-list li {
            padding: 15px;
            background: #eaf0f6;
            border-radius: 8px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .creneau-info { font-weight: 600; color: var(--text-color); }
        .creneau-services { font-size: 0.9em; color: #666; }
        .creneau-actions { display: flex; gap: 10px; margin-top: 10px; }
        .creneau-actions form, .creneau-actions a { flex-grow: 1; }
        .search-bar {
            margin-bottom: 20px;
            padding: 10px;
            font-size: 1em;
            border-radius: 8px;
            border: 1px solid #ddd;
            width: 100%;
            box-sizing: border-box;
        }
        /* Style pour le calendrier de sélection de dates */
        #date-calendar-container {
            background-color: var(--card-background);
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px var(--shadow-color);
        }
        .fc .fc-daygrid-day-frame.selected {
            background-color: #c9e2ff;
            border: 2px solid var(--primary-color);
            position: relative;
        }
        .fc .fc-daygrid-day-frame.selected::after {
            content: "✔️";
            position: absolute;
            top: 5px;
            right: 5px;
            font-size: 1.2em;
        }
        .fc-daygrid-day-frame.selected:hover {
            cursor: pointer;
            background-color: #a3c7f0;
        }
        #selected-dates-list {
            list-style: none;
            padding: 0;
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 10px;
        }
        #selected-dates-list li {
            background-color: var(--primary-color);
            color: #fff;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.9em;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="panel">
            <h1>Espace d'Administration 🧑‍💼</h1>
            <h2>Liste des créneaux à venir 📅</h2>
            <input type="text" id="search-creneau" class="search-bar" placeholder="Rechercher par date ou service...">
            <div class="creneaux-list-container">
                <ul id="creneaux-list">
                    <?php if (!empty($all_creneaux)): ?>
                        <?php foreach ($all_creneaux as $creneau): ?>
                            <?php 
                                $date_formatee = htmlspecialchars(date('d/m/Y', strtotime($creneau['date'])));
                                $heure_debut_formatee = htmlspecialchars(substr($creneau['heure_debut'], 0, 5));
                                $heure_fin_formatee = htmlspecialchars(substr($creneau['heure_fin'], 0, 5));
                                $services_noms = htmlspecialchars($creneau['services_noms'] ?? 'Aucun');
                            ?>
                            <li data-date="<?php echo $creneau['date']; ?>" data-services="<?php echo $services_noms; ?>">
                                <span class="creneau-info">
                                    <?php echo $date_formatee . ' de ' . $heure_debut_formatee . ' à ' . $heure_fin_formatee; ?>
                                </span>
                                <span class="creneau-services">✨ Services : <?php echo $services_noms; ?></span>
                                <div class="creneau-actions">
                                    <a href="modifier_creneau.php?id=<?php echo htmlspecialchars($creneau['id']); ?>" class="button-link edit-btn">✏️ Modifier</a>
                                    <form method="post" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce créneau ?');">
                                        <input type="hidden" name="delete_creneau" value="1">
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($creneau['id']); ?>">
                                        <button type="submit" class="delete-btn">🗑️ Supprimer</button>
                                    </form>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>Aucun créneau n'a encore été créé. 😢</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <div class="panel">
            <h2>Générer de nouveaux créneaux ➕</h2>
            <form id="add-creneaux-form" method="post" class="form-section">
                <input type="hidden" name="add_creneaux" value="1">
                
                <label>Sélectionner les dates :</label>
                <div id="date-calendar-container">
                    <div id="date-calendar"></div>
                </div>
                <ul id="selected-dates-list"></ul>
                <input type="hidden" id="add-dates" name="dates" required>

                <div>
                    <label for="add-heure-debut">Heure de début :</label>
                    <input type="time" id="add-heure-debut" name="heure_debut" required>
                </div>
                <div>
                    <label for="add-heure-fin">Heure de fin :</label>
                    <input type="time" id="add-heure-fin" name="heure_fin" required>
                </div>
                
                <div class="services-group">
                    <span class="services-group-title">Services disponibles :</span>
                    <?php foreach ($services as $service): ?>
                        <div class="services-group-item">
                            <input type="checkbox" id="service-<?php echo htmlspecialchars($service['id']); ?>" name="services[]" value="<?php echo htmlspecialchars($service['id']); ?>">
                            <label for="service-<?php echo htmlspecialchars($service['id']); ?>"><?php echo htmlspecialchars($service['nom']); ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="submit">Générer les créneaux</button>
            </form>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/locales-all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-creneau');
            const creneauList = document.getElementById('creneaux-list');
            const creneaux = creneauList.getElementsByTagName('li');

            searchInput.addEventListener('keyup', function() {
                const filter = searchInput.value.toLowerCase();
                Array.from(creneaux).forEach(function(creneau) {
                    const date = creneau.getAttribute('data-date');
                    const services = creneau.getAttribute('data-services').toLowerCase();
                    
                    if (date.includes(filter) || services.includes(filter)) {
                        creneau.style.display = '';
                    } else {
                        creneau.style.display = 'none';
                    }
                });
            });

            // Logique du calendrier de sélection de dates
            const calendarEl = document.getElementById('date-calendar');
            const selectedDatesInput = document.getElementById('add-dates');
            const selectedDatesList = document.getElementById('selected-dates-list');
            let selectedDates = [];

            const calendar = new FullCalendar.Calendar(calendarEl, {
                locale: 'fr',
                initialView: 'dayGridMonth',
                selectable: true,
                dateClick: function(info) {
                    const dateStr = info.dateStr;
                    const index = selectedDates.indexOf(dateStr);
                    const dayEl = info.dayEl.querySelector('.fc-daygrid-day-frame');

                    if (index > -1) {
                        // Si la date est déjà sélectionnée, la désélectionner
                        selectedDates.splice(index, 1);
                        dayEl.classList.remove('selected');
                    } else {
                        // Sinon, la sélectionner
                        selectedDates.push(dateStr);
                        dayEl.classList.add('selected');
                    }
                    updateSelectedDates();
                },
                // Configuration pour s'assurer que les jours sont cliquables même s'ils sont vides
                dayMaxEvents: true
            });
            calendar.render();

            function updateSelectedDates() {
                selectedDates.sort(); // Pour avoir les dates dans l'ordre chronologique
                selectedDatesInput.value = selectedDates.join(',');
                selectedDatesList.innerHTML = '';
                selectedDates.forEach(date => {
                    const li = document.createElement('li');
                    li.textContent = new Date(date).toLocaleDateString('fr-FR');
                    selectedDatesList.appendChild(li);
                });
            }
        });
    </script>
</body>
</html>