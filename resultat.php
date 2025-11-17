<?php
require 'config.php';
require 'auth.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

// Vérifier accès DMM ou Centre Recherche
$id_utilisateur = $_SESSION['id_utilisateur'];
$stmt = $pdo->prepare("
    SELECT s.type
    FROM utilisateur u
    LEFT JOIN siege s ON u.id_siege = s.id_siege
    WHERE u.id_utilisateur = ?
");
$stmt->execute([$id_utilisateur]);
$type_siege = strtolower($stmt->fetchColumn());

if ($type_siege !== 'dmm' && $type_siege !== 'centre_recherche') {
    header("Location: index.php");
    exit();
}

// Récupération de TOUS les échantillons envoyés
$query = "
SELECT e.*, en.nom AS nom_engin, u.prenom, u.nom AS nom_user,
       GROUP_CONCAT(p.nom SEPARATOR ', ') AS produits_lies
FROM echantillon e
LEFT JOIN engin en ON e.idEngin = en.idEngin
LEFT JOIN utilisateur u ON e.id_utilisateur = u.id_utilisateur
LEFT JOIN echantillon_produit ep ON e.id_echantillon = ep.id_echantillon
LEFT JOIN produit p ON ep.idProduit = p.idProduit
WHERE e.envoye = 1
GROUP BY e.id_echantillon
ORDER BY e.id_echantillon DESC
";
$allEchantillons = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

// Récupérer résultats
$queryResultats = "SELECT r.*, c.nom AS nom_composant
FROM resultat r
LEFT JOIN composant c 
    ON r.id_comp = c.id_comp
INNER JOIN echantillon_produit ep 
    ON r.id_echantillon = ep.id_echantillon
ORDER BY r.id_echantillon, r.id_resultat

";
$resultats = $pdo->query($queryResultats)->fetchAll(PDO::FETCH_ASSOC);

// Grouper résultats par échantillon
$resultats_par_echantillon = [];
foreach ($resultats as $res) {
    $resultats_par_echantillon[$res['id_echantillon']][] = $res;
}

// Filtrer échantillons sans résultat
$echantillons_sans_resultat = array_filter($allEchantillons, function ($e) use ($resultats_par_echantillon) {
    return !isset($resultats_par_echantillon[$e['id_echantillon']]);
});
if (isset($_POST['add_composant'])) {
    $nom = $_POST['nom_comp'];
    $type = $_POST['type'];
    $pdo->prepare("INSERT INTO composant (nom, type) VALUES (?, ?)")->execute([$nom, $type]);
    header("Location: resultat.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Résultat des Analyses</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="sidebar.css" rel="stylesheet" />
<style>
.card-resultat {
    border: 1px solid #dee2e6;
    border-radius: 12px;
    background: #fff;
    transition: transform 0.2s, box-shadow 0.2s;
    cursor: pointer;
    padding: 1rem;
    height: 100%;
}
.card-resultat:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 16px rgba(0,0,0,0.1);
}
.card-resultat h5 {
    font-size: 1.1rem;
    margin-bottom: 0.5rem;
}
.card-resultat small {
    color: #6c757d;
}
</style>
</head>
<body class="bg-light">
<?php include 'sidebar.php'; ?>

<div id="content" class="p-3">
<h3>Les echantillons</h3>

<!-- ✅ Alerte de succès -->
<div id="successAlert" class="alert alert-success d-none" role="alert">
    Résultat ajouté avec succès !
</div>

    <div class="mb-3">
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addComposantModal">+ Ajouter un Composant</button>
    </div>
<!-- ✅ Table des échantillons sans résultat -->
<table class="table table-bordered table-hover">
<thead class="table-dark">
<tr>
<th>ID</th><th>Date Prélèvement</th><th>Engin</th><th>Code commande </th><th>Produits</th><th>Utilisateur</th><th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach ($echantillons_sans_resultat as $e): ?>
<tr>
<td><?= htmlspecialchars($e['id_echantillon']) ?></td>
<td><?= htmlspecialchars($e['date_prelevement']) ?></td>
<td><?= htmlspecialchars($e['nom_engin']) ?></td>
<td><?= htmlspecialchars($e['code_commande']) ?></td>
<td><?= htmlspecialchars($e['produits_lies']) ?></td>
<td><?= htmlspecialchars($e['prenom'] . ' ' . $e['nom_user']) ?></td>

<td>
    <?php if ($type_siege !== 'admin' && $type_siege !== 'dmm'): ?>
        <button class="btn btn-primary btn-sm afficher-btn"
                data-id="<?= $e['id_echantillon'] ?>">
            Afficher
        </button>
    <?php else: ?>
        <!-- Bouton masqué pour admin ou DMM -->
        <span class="text-muted">Accès restreint</span>
    <?php endif; ?>
</td>

</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<!-- ✅ Cards des résultats enregistrés -->
<h4 class="mt-5 mb-3">Résultats </h4>
<div class="row g-3">
<?php if (empty($resultats_par_echantillon)): ?>
    <p>Aucun résultat enregistré pour le moment.</p>
<?php else: ?>
    <?php foreach ($resultats_par_echantillon as $id_echantillon => $resultats): ?>
        <?php
            $echantillon = null;
            foreach ($allEchantillons as $e) {
                if ($e['id_echantillon'] == $id_echantillon) {
                    $echantillon = $e;
                    break;
                }
            }
            if (!$echantillon) continue;
        ?>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <div class="card-resultat" data-id="<?= $id_echantillon ?>">
                <h5>Échantillon #<?= htmlspecialchars($id_echantillon) ?></h5>
                <small><?= htmlspecialchars($echantillon['date_prelevement']) ?> - <?= htmlspecialchars($echantillon['nom_engin']) ?></small>
                <p class="mt-2"><strong>Produits:</strong> <?= htmlspecialchars($echantillon['produits_lies']) ?></p>
                <p><i class="fa-solid fa-microscope"></i> Voir les composants</p>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>

<!-- ✅ Modal formulaire résultat -->
<div class="modal fade" id="modalResultat">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<form id="formResultat">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title">Ajouter Résultat d'Analyse</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body" id="modal-body-resultat">
<p>Chargement...</p>
</div>
<div class="modal-footer">
<button type="submit" class="btn btn-success">Enregistrer Résultats</button>
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
</div>
</form>
</div>
</div>
</div>

<!-- ✅ Modal affichage détail résultat -->
<div class="modal fade" id="modalInfoCard">
<div class="modal-dialog modal-lg">
<div class="modal-content">
<div class="modal-header bg-primary text-white">
<h5 class="modal-title">Détails du Résultat</h5>
<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body" id="bodyInfoCard">
Chargement...
</div>
<div class="modal-footer">
<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
</div>
</div>
</div>
</div>
<!-- ✅ Modal Ajouter Composant -->
<div class="modal fade" id="addComposantModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title">Ajouter un Composant</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Nom du composant</label>
            <input type="text" class="form-control" name="nom_comp" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Type</label>
<select name="type" class="form-select" required>
        <option value="metaux_residus" selected>metaux_residus</option>
                <option value="contaminants" selected>Contaminants</option>

    </select>          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="add_composant" class="btn btn-success">Enregistrer</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="sidebar.js"></script>

<script>
// ✅ Gestion bouton afficher
$('.afficher-btn').click(function(){
    const id_echantillon = $(this).data('id');
    $.post('load_resultat_form.php', {id_echantillon: id_echantillon}, function(data){
        $('#modal-body-resultat').html(data);
        $('#modalResultat').modal('show');
    });
});

// ✅ Soumission formulaire résultat
$('#formResultat').submit(function(e){
    e.preventDefault();
    const formData = $(this).serialize();
    $.post('save_resultat.php', formData, function(response){
        if(response.trim() === 'success'){
            $('#modalResultat').modal('hide');
            $('#successAlert').removeClass('d-none');
            setTimeout(() => {
                $('#successAlert').addClass('d-none');
                location.reload();
            }, 1000);
        } else {
            alert('Erreur lors de l\'ajout.');
        }
    });
});

// ✅ Gestion clic sur card
$('.card-resultat').click(function(){
    const id = $(this).data('id');
    $.post('load_resultat_info.php', {id_echantillon: id}, function(data){
        $('#bodyInfoCard').html(data);
        $('#modalInfoCard').modal('show');
    });
});
</script>
</body>
</html>
