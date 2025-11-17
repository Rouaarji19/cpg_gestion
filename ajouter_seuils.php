<?php
require 'config.php';

$idProduit = $_GET['idProduit'] ?? null;
if (!$idProduit) {
    die("ID produit manquant.");
}

// Récupérer les composants associés à ce produit
$composants = $pdo->prepare("
    SELECT pc.id_comp, c.nom, c.type, pc.seuil 
    FROM produit_composant pc 
    JOIN composant c ON pc.id_comp = c.id_comp 
    WHERE pc.idProduit = ?
");
$composants->execute([$idProduit]);
$composants = $composants->fetchAll(PDO::FETCH_ASSOC);

// Si on a soumis le formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST['seuils'] as $id_comp => $seuil) {
        $stmt = $pdo->prepare("UPDATE produit_composant SET seuil = ? WHERE idProduit = ? AND id_comp = ?");
        $stmt->execute([$seuil, $idProduit, $id_comp]);
    }
    echo "✅ Seuils enregistrés avec succès.";
}
?>

<h2>Ajouter les seuils pour le produit</h2>
<form method="post">
    <table border ="1">
        <tr>
            <th>Nom Composant</th>
            <th>Type</th>
            <th>Seuil</th>
        </tr>
        <?php foreach ($composants as $comp): ?>
            <tr>
                <td><?= htmlspecialchars($comp['nom']) ?></td>
                <td><?= htmlspecialchars($comp['type']) ?></td>
                <td>
                    <input type="number" name="seuils[<?= $comp['id_comp'] ?>]" 
                           value="<?= htmlspecialchars($comp['seuil']) ?>" min="0" step="1" required>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
    <button type="submit">✅ Enregistrer les seuils</button>
</form>
