<?php
require 'config.php';
require 'auth.php';

if (!isset($_GET['id'])) {
    header("Location: utilisateurs.php");
    exit();
}

$id = $_GET['id'];

// Récupérer les infos de l'utilisateur
$stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    echo "Utilisateur introuvable.";
    exit();
}

// Traitement de la modification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $role = $_POST['role'];

    $stmt = $pdo->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, role = ? WHERE id_utilisateur = ?");
    $stmt->execute([$nom, $prenom, $role, $id]);

    header("Location: utilisateurs.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier Utilisateur</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h2>Modifier l'utilisateur</h2>
    <form method="post">
        <div class="mb-3">
            <label>Nom</label>
            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($user['nom']) ?>" required>
        </div>
        <div class="mb-3">
            <label>Prénom</label>
            <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($user['prenom']) ?>" required>
        </div>
        <div class="mb-3">
            <label>Rôle</label>
            <select name="role" class="form-select" required>
                <option value="echantillionneur siege" <?= $user['role'] == 'echantillionneur siege' ? 'selected' : '' ?>>Echantillonneur</option>
                <option value="admin DMM" <?= $user['role'] == 'admin DMM' ? 'selected' : '' ?>>Administrateur DMM</option>
                <option value="Consultant" <?= $user['role'] == 'Consultant' ? 'selected' : '' ?>>Consultant</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="utilisateurs.php" class="btn btn-secondary">Annuler</a>
    </form>
</div>
</body>
</html>
