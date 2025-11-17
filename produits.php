<?php
require 'config.php';
require 'auth.php';

$produits = $pdo->query("SELECT * FROM produit ORDER BY idProduit ASC")->fetchAll(PDO::FETCH_ASSOC);
$composants = $pdo->query("SELECT * FROM composant WHERE type = 'metaux_additifs' ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);

// Ajouter produit
if (isset($_POST['add_produit'])) {
    $nom = $_POST['nom'];
    $pdo->prepare("INSERT INTO produit (nom) VALUES (?)")->execute([$nom]);
    $idProduit = $pdo->lastInsertId();

    if (!empty($_POST['composants'])) {
        $stmt = $pdo->prepare("INSERT INTO produit_composant (idProduit, id_comp, seuil) VALUES (?, ?, ?)");
        foreach ($_POST['composants'] as $id_comp) {
            $seuil = isset($_POST['seuil'][$id_comp]) ? $_POST['seuil'][$id_comp] : 0;
            $stmt->execute([$idProduit, $id_comp, $seuil]);
        }
    }
    header("Location: produits.php");
    exit();
}

// Ajouter composant
if (isset($_POST['add_composant'])) {
    $nom = $_POST['nom_comp'];
    $type = $_POST['type'];
    $pdo->prepare("INSERT INTO composant (nom, type) VALUES (?, ?)")->execute([$nom, $type]);
    header("Location: produits.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Produits & Composants</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="sidebar.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'sidebar.php'; ?>

<div id="content"> 
    <h2 class="mb-4">Gestion des Produits</h2>

    <div class="mb-3">
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addProduitModal">+ Ajouter un Produit</button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addComposantModal">+ Ajouter un Composant</button>
    </div>

    <div class="card">
        <div class="card-header bg-dark text-white">Liste des Produits</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover">
                <thead class="table-secondary">
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Composants liés</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($produits as $prod): ?>
                        <tr>
                            <td><?= $prod['idProduit'] ?></td>
                            <td><?= htmlspecialchars($prod['nom']) ?></td>
                            <td>
                                <?php
                                    $stmt = $pdo->prepare("
                                        SELECT c.nom, c.type, pc.seuil FROM produit_composant pc
                                        JOIN composant c ON pc.id_comp = c.id_comp
                                        WHERE pc.idProduit = ?
                                    ");
                                    $stmt->execute([$prod['idProduit']]);
                                    $comps = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($comps as $c) {
                                        echo htmlspecialchars($c['nom']) . " (" . htmlspecialchars($c['type']) . ") - Seuil : " . htmlspecialchars($c['seuil']) . "<br>";
                                    }
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (count($produits) === 0): ?>
                        <tr><td colspan="3" class="text-center">Aucun produit enregistré.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Ajouter Produit -->
<div class="modal fade" id="addProduitModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Ajouter un Produit</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
            <label>Nom du produit</label>
            <input type="text" name="nom" class="form-control" required>
        </div>
        <label>Composants :</label><br>
        <?php foreach ($composants as $comp): ?>
            <div class="form-check d-flex align-items-center mb-2">
                <input class="form-check-input me-2" type="checkbox" name="composants[]" value="<?= $comp['id_comp'] ?>" id="comp<?= $comp['id_comp'] ?>">
                <label class="form-check-label me-3" for="comp<?= $comp['id_comp'] ?>">
                    <?= htmlspecialchars($comp['nom']) ?> (<?= htmlspecialchars($comp['type']) ?>)
                </label>
                <input type="number" name="seuil[<?= $comp['id_comp'] ?>]" class="form-control" style="width:100px;" min="0" placeholder="Valeur" disabled>
            </div>
        <?php endforeach; ?>
      </div>
      <div class="modal-footer">
        <button type="submit" name="add_produit" class="btn btn-success">Ajouter</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Ajouter Composant -->
<div class="modal fade" id="addComposantModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="post" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Ajouter un Composant</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
            <label>Nom du composant</label>
            <input type="text" name="nom_comp" class="form-control" required>
        </div>
        <div class="mb-3">
    <label>Type</label>
    <select name="type" class="form-select" required>
        <option value="metaux_additifs" selected>metaux_additifs</option>
    </select>
</div>

      </div>
      <div class="modal-footer">
        <button type="submit" name="add_composant" class="btn btn-primary">Ajouter</button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<script>
document.querySelectorAll('.form-check-input').forEach(function(checkbox) {
    checkbox.addEventListener('change', function() {
        const seuilInput = this.closest('div').querySelector('input[type="number"]');
        seuilInput.disabled = !this.checked;
        if (!this.checked) seuilInput.value = '';
    });
});
</script>

<script src="sidebar.js"></script>
</body>
</html>
