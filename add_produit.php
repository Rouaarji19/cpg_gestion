<?php
require 'config.php';

// Récupérer tous les composants
$composants = $pdo->query("SELECT id_comp, nom, type FROM composant")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un produit</title>
    <style>
        .seuil-field {
            display: none;
            margin-left: 20px;
        }
    </style>
</head>
<body>
    <h2>Ajouter un nouveau produit</h2>

    <form action="add_produit.php" method="POST">
        <label for="nom_produit">Nom du produit :</label>
        <input type="text" name="nom_produit" id="nom_produit" required><br><br>

        <h3>Choisir les composants :</h3>
        <?php foreach ($composants as $comp): ?>
            <?php if ($comp['type'] === 'metaux additif'): ?>
                <div>
                    <input type="checkbox" name="composants[]" id="comp_<?= $comp['id_comp'] ?>" value="<?= $comp['id_comp'] ?>" onchange="toggleSeuil(<?= $comp['id_comp'] ?>)">
                    <label for="comp_<?= $comp['id_comp'] ?>"><?= htmlspecialchars($comp['nom']) ?> (<?= $comp['type'] ?>)</label>
                    
                    <div class="seuil-field" id="seuil_field_<?= $comp['id_comp'] ?>">
                        <label>Seuil :</label>
                        <input type="number" step="0.01" name="seuils[<?= $comp['id_comp'] ?>]">
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <br>
        <button type="submit">Ajouter le produit</button>
    </form>

    <script>
        function toggleSeuil(id) {
            const checkbox = document.getElementById('comp_' + id);
            const seuilField = document.getElementById('seuil_field_' + id);
            seuilField.style.display = checkbox.checked ? 'inline-block' : 'none';
        }
    </script>
</body>
</html>
