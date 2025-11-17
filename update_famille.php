<?php
require 'config.php';

// Vérifier si l'ID est fourni dans l'URL
if (!isset($_GET['id'])) {
    echo "ID famille manquant.";
    exit();
}

$id = $_GET['id'];

// Récupérer les données de la famille à modifier
$stmt = $pdo->prepare("SELECT * FROM familleEngin WHERE id_Famille = ?");
$stmt->execute([$id]);
$famille = $stmt->fetch();

if (!$famille) {
    echo "Famille non trouvée.";
    exit();
}

// Si le formulaire est soumis
if (isset($_POST['update'])) {
    $nouveauNom = $_POST['nom'];

    $stmt = $pdo->prepare("UPDATE familleEngin SET nom = ? WHERE id_Famille = ?");
    $stmt->execute([$nouveauNom, $id]);

    // Redirection vers la page de gestion après modification
    header("Location: famille.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Modifier Famille</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
</head>
<body class="bg-light">
<div class="container mt-5">
    <h3>Modifier Famille</h3>
    <form method="post">
        <div class="mb-3">
            <label>ID Famille</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($famille['id_Famille']) ?>" disabled>
        </div>
        <div class="mb-3">
            <label>Nom</label>
            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($famille['nom']) ?>" required>
        </div>
        <button type="submit" name="update" class="btn btn-success">Enregistrer</button>
        <a href="famille.php" class="btn btn-secondary">Annuler</a>
    </form>
</div>
</body>
</html>
