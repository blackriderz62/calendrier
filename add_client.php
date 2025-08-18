<?php
// add_client.php
// Ce script sera appelé par JavaScript pour ajouter un client
// et retourner son ID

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
    echo json_encode(['success' => false, 'error' => 'Erreur de connexion à la base de données.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom'])) {
    $nom = trim($_POST['nom']);
    if (!empty($nom)) {
        // Insérer le nouveau client dans la base de données
        $stmt = $pdo->prepare("INSERT INTO clients (nom) VALUES (?)");
        $stmt->execute([$nom]);
        $client_id = $pdo->lastInsertId();

        // Retourner l'ID du nouveau client au format JSON
        echo json_encode(['success' => true, 'id' => $client_id]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Le nom du client ne peut pas être vide.']);
    }
}
?>