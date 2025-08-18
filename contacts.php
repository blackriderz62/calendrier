<?php
require_once 'db.php';

// -----------------------------------------------------------
// Ensure required tables exist
// -----------------------------------------------------------
$conn->query("CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    adresse TEXT,
    email VARCHAR(255),
    telephone VARCHAR(50)
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

$conn->query("CREATE TABLE IF NOT EXISTS rdv (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NULL,
    nom_manuel VARCHAR(255),
    date_rdv DATETIME NOT NULL,
    description TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

// -----------------------------------------------------------
// Handle adding new client
// -----------------------------------------------------------
$errors = [];
$success_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_client') {
    $nom       = trim($_POST['nom'] ?? '');
    $adresse   = trim($_POST['adresse'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');

    if ($nom === '') {
        $errors[] = "Le nom du client est obligatoire.";
    }

    if (!$errors) {
        $stmt = $conn->prepare("INSERT INTO clients (nom, adresse, email, telephone) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssss', $nom, $adresse, $email, $telephone);
        if ($stmt->execute()) {
            $success_msg = "✔️ Client ajouté avec succès !";
        } else {
            $errors[] = "Erreur lors de l'ajout du client : " . $conn->error;
        }
    }
}

// -----------------------------------------------------------
// Fetch clients list
// -----------------------------------------------------------
$clients = [];
$res = $conn->query("SELECT * FROM clients ORDER BY nom");
while ($row = $res && $row->fetch_assoc()) {
    $clients[] = $row;
}

// -----------------------------------------------------------
// Fetch details for selected client
// -----------------------------------------------------------
$selected_client = null;
$client_rdv = [];
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("SELECT * FROM clients WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $selected_client = $stmt->get_result()->fetch_assoc();

    if ($selected_client) {
        $stmt_rdv = $conn->prepare("SELECT * FROM rdv WHERE client_id = ? ORDER BY date_rdv DESC");
        $stmt_rdv->bind_param('i', $id);
        $stmt_rdv->execute();
        $client_rdv = $stmt_rdv->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}

include 'header.php';
?>
<style>
.contacts-container {
  max-width: 1000px;
  margin: 2rem auto;
  background: #232a3a;
  padding: 2rem;
  border-radius: 1rem;
  border: 2px solid #2196f3;
  color: #fff;
}
.contacts-grid {
  display: grid;
  grid-template-columns: 1fr 2fr;
  gap: 2rem;
}
.contacts-list ul {
  list-style: none;
  padding: 0;
  margin: 0;
}
.contacts-list li {
  margin-bottom: 0.5rem;
}
.contacts-list a {
  color: #4caf50;
  text-decoration: none;
  font-weight: 600;
}
.contacts-list a:hover { color: #66bb6a; }
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; margin-bottom: 0.3rem; }
.contacts-btn {
  background: #4caf50;
  border: none;
  padding: 0.6rem 1.2rem;
  border-radius: 8px;
  color: #fff;
  font-weight: 600;
  cursor: pointer;
}
.contacts-btn:hover { background: #66bb6a; }
.error { background: #e53935; padding: 0.4rem 0.8rem; border-radius: 6px; margin-bottom: 0.8rem; }
.success { background: #43a047; padding: 0.4rem 0.8rem; border-radius: 6px; margin-bottom: 0.8rem; }
.rdv-item { background: #1a2233; border: 1px solid #444; padding: 0.8rem 1rem; border-radius: 8px; margin-bottom: 0.6rem; }
</style>
<div class="contacts-container">
  <h1 style="text-align:center; margin-bottom:1.5rem;">📇 Gestion des contacts</h1>
  <div class="contacts-grid">
    <!-- Liste des clients -->
    <div class="contacts-list">
      <h2>👥 Mes clients</h2>
      <ul>
        <?php foreach ($clients as $c): ?>
          <li>
            <a href="contacts.php?id=<?= $c['id'] ?>"><?= htmlspecialchars($c['nom']) ?></a>
          </li>
        <?php endforeach; ?>
        <?php if (empty($clients)): ?>
          <li>Aucun client pour le moment.</li>
        <?php endif; ?>
      </ul>
    </div>

    <!-- Détails / Formulaire -->
    <div>
      <?php if ($selected_client): ?>
        <h2>📄 Détails du client</h2>
        <p><strong>Nom :</strong> <?= htmlspecialchars($selected_client['nom']) ?></p>
        <?php if ($selected_client['adresse']): ?><p><strong>Adresse :</strong> <?= nl2br(htmlspecialchars($selected_client['adresse'])) ?></p><?php endif; ?>
        <?php if ($selected_client['email']): ?><p><strong>Email :</strong> <a style="color:#4caf50" href="mailto:<?= htmlspecialchars($selected_client['email']) ?>"><?= htmlspecialchars($selected_client['email']) ?></a></p><?php endif; ?>
        <?php if ($selected_client['telephone']): ?><p><strong>Téléphone :</strong> <a style="color:#4caf50" href="tel:<?= htmlspecialchars($selected_client['telephone']) ?>"><?= htmlspecialchars($selected_client['telephone']) ?></a></p><?php endif; ?>

        <h3 style="margin-top:1.5rem;">📅 Rendez-vous</h3>
        <?php if ($client_rdv): ?>
          <?php foreach ($client_rdv as $r): ?>
            <div class="rdv-item">
              <strong><?= date('d/m/Y H:i', strtotime($r['date_rdv'])) ?></strong><br>
              <?= htmlspecialchars($r['description']) ?>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p>Aucun rendez-vous pour ce client.</p>
        <?php endif; ?>
      <?php else: ?>
        <h2>➕ Ajouter un client</h2>
        <?php foreach ($errors as $e): ?><div class="error">❌ <?= htmlspecialchars($e) ?></div><?php endforeach; ?>
        <?php if ($success_msg): ?><div class="success"><?= $success_msg ?></div><?php endif; ?>
        <form method="post">
          <input type="hidden" name="action" value="add_client">
          <div class="form-group">
            <label for="nom">Nom *</label>
            <input type="text" id="nom" name="nom" required style="width:100%; padding:0.5rem; border-radius:6px; border:1px solid #555; background:#1a2233; color:#fff;">
          </div>
          <div class="form-group">
            <label for="adresse">Adresse</label>
            <textarea id="adresse" name="adresse" rows="3" style="width:100%; padding:0.5rem; border-radius:6px; border:1px solid #555; background:#1a2233; color:#fff;"></textarea>
          </div>
          <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" style="width:100%; padding:0.5rem; border-radius:6px; border:1px solid #555; background:#1a2233; color:#fff;">
          </div>
          <div class="form-group">
            <label for="telephone">Téléphone</label>
            <input type="text" id="telephone" name="telephone" style="width:100%; padding:0.5rem; border-radius:6px; border:1px solid #555; background:#1a2233; color:#fff;">
          </div>
          <button class="contacts-btn" type="submit">Ajouter</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include 'footer.php'; ?>