<?php
require 'config.php';
require 'auth.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

$id_utilisateur = $_SESSION['id_utilisateur'];

// Récupérer infos utilisateur + siège
$user_stmt = $pdo->prepare("
    SELECT u.nom, u.prenom, s.lib AS nom_siege, u.id_siege, u.role
    FROM utilisateur u
    LEFT JOIN siege s ON u.id_siege = s.id_siege
    WHERE u.id_utilisateur = ?
");
$user_stmt->execute([$id_utilisateur]);
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Variables utiles
$lib_siege            = $user['nom_siege'] ?? '';
$id_siege_utilisateur = $user['id_siege'] ?? null;
$role_utilisateur     = strtolower(trim($user['role'] ?? ''));
// Vérifier si rôle autorisé
$roles_autorises = ['echantillionneur', 'gestion_stock'];
if (!in_array($role_utilisateur, $roles_autorises) && stripos($role_utilisateur, 'admin') === false){
    header("Location: index.php");
    exit();
}
// Désactiver ou non le champ code_commande
$disabled_code_commande = ($role_utilisateur === 'gestion_stock') ? '' : 'disabled';

// Vérifier si l'utilisateur est admin
$isAdmin = stripos($role_utilisateur, 'admin') !== false;

// Récupération des engins
if ($isAdmin) {
    // Tous les engins pour les admins
    $engins_stmt = $pdo->query("SELECT idEngin, nom FROM engin ORDER BY idEngin ASC");
    $engins = $engins_stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Seulement les engins de son siège pour les autres utilisateurs
    $engins_stmt = $pdo->prepare("SELECT idEngin, nom FROM engin WHERE id_siege = ? ORDER BY idEngin ASC");
    $engins_stmt->execute([$id_siege_utilisateur]);
    $engins = $engins_stmt->fetchAll(PDO::FETCH_ASSOC);
}


// Produits
$produits = $pdo->query("SELECT idProduit, nom FROM produit ORDER BY idProduit ASC")->fetchAll(PDO::FETCH_ASSOC);

// Échantillons
$query = "
SELECT e.*, u.nom AS nom_user, u.prenom AS prenom_user, s.lib AS nom_siege,
       en.nom AS nom_engin,
       GROUP_CONCAT(p.nom SEPARATOR ', ') AS produits_lies
FROM echantillon e
LEFT JOIN utilisateur u ON e.id_utilisateur = u.id_utilisateur
LEFT JOIN siege s ON u.id_siege = s.id_siege
LEFT JOIN engin en ON e.idEngin = en.idEngin
LEFT JOIN echantillon_produit ep ON e.id_echantillon = ep.id_echantillon
LEFT JOIN produit p ON ep.idProduit = p.idProduit
";

if (!$isAdmin) {
    $query .= " WHERE u.id_utilisateur = :id_utilisateur ";
}

$query .= " GROUP BY e.id_echantillon ORDER BY e.id_echantillon DESC";

$stmt = $pdo->prepare($query);
$isAdmin ? $stmt->execute() : $stmt->execute(['id_utilisateur' => $id_utilisateur]);
$echantillons = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Analyses</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="sidebar.css" rel="stylesheet" />
</head>
<body>
<div id="content">
    <?php include 'sidebar.php'; ?>
    
    <h4>Gestion des Analyses</h4>

    <div class="d-flex justify-content-end p-2">
        <span class="badge bg-primary">
            <i class="fas fa-user"></i>
            <?= htmlspecialchars($user['prenom'] . ' ' . $user['nom']) ?> —
            <?= htmlspecialchars($user['nom_siege']) ?>
        </span>
    </div>

    <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#modalForm">Ajouter / Sauvegarder</button>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Date Prélèvement</th>
                <th>Engin</th>
                 <th>Code commande </th>
                <th>Produits</th>
                <th>Utilisateur</th>
                <th>Siège</th>
                <th>Date Envoi</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($echantillons as $e): ?>
            <tr>
                <td><?= $e['id_echantillon'] ?></td>
                <td><?= htmlspecialchars($e['date_prelevement']) ?></td>
                <td><?= htmlspecialchars($e['nom_engin']) ?></td>
                <td><?= htmlspecialchars($e['code_commande']) ?></td>

                <td><?= htmlspecialchars($e['produits_lies']) ?></td>
                <td><?= htmlspecialchars($e['prenom_user'] . ' ' . $e['nom_user']) ?></td>
                <td><?= htmlspecialchars($e['nom_siege']) ?></td>
                <td><?= htmlspecialchars($e['date_envoi'] ?? '') ?></td>
                <td>
                    <button class="btn btn-primary btn-sm edit-btn"
                        data-id="<?= $e['id_echantillon'] ?>"
                        data-date="<?= $e['date_prelevement'] ?>"
                        data-engin="<?= $e['idEngin'] ?>"
                        <?= $e['envoye'] ? 'disabled' : '' ?>>
                        Modifier
                    </button>
                    <button class="btn btn-warning btn-sm send-btn"
                        data-id="<?= $e['id_echantillon'] ?>"
                        <?= $e['envoye'] ? 'disabled' : '' ?>>
                        Envoyer
                    </button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Modal Form -->
<div class="modal fade" id="modalForm">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="formEchantillon">
                <div class="modal-body">
                    <input type="hidden" name="id_echantillon" id="id_echantillon">

                    <div class="mb-3">
                        <label>Date de Prélèvement</label>
                        <input type="date" name="date_prelevement" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label>Engin</label>
                        <select name="idEngin" class="form-select" >
                            <?php foreach ($engins as $en): ?>
                                <option value="<?= $en['idEngin'] ?>"><?= htmlspecialchars($en['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Produits</label>
                        <?php foreach ($produits as $p): ?>
                            <div class="form-check">
                                <input type="checkbox" name="produits[]" value="<?= $p['idProduit'] ?>"
                                    class="form-check-input produit-checkbox" id="prod<?= $p['idProduit'] ?>">
                                <label class="form-check-label" for="prod<?= $p['idProduit'] ?>"><?= htmlspecialchars($p['nom']) ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mb-3">
                        <label>Code Commande</label>
<input type="text" name="code_commande" class="form-control" <?= $disabled_code_commande ?>>
                    </div>

                    <div class="mb-3">
                        <label>Commentaire</label>
                        <textarea name="commentaire" class="form-control"></textarea>
                    </div>

                    
                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">Sauvegarder</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="sidebar.js"></script>

<script>
$('.edit-btn').click(function() {
    const id = $(this).data('id');
    const date = $(this).data('date');
    const engin = $(this).data('engin');

    $('#id_echantillon').val(id);
    $('[name="date_prelevement"]').val(date);
    $('[name="idEngin"]').val(engin);
    $('.produit-checkbox').prop('checked', false);

    $.post('load_produits_echantillon.php', { id_echantillon: id }, function(data) {
        try {
            const produits = JSON.parse(data);
            produits.forEach(function(prodId) {
                $('#prod' + prodId).prop('checked', true);
            });
            const modal = new bootstrap.Modal(document.getElementById('modalForm'));
            modal.show();
        } catch (e) {
            alert("Erreur de chargement des produits.");
        }
    });
});

$('#formEchantillon').submit(function(e) {
    e.preventDefault();
    const formData = $(this).serialize();
    $.post('save_echantillon.php', formData, function(response) {
        if (response.trim() === 'added' || response.trim() === 'updated') {
            location.reload();
        } else if (response.trim() === 'locked') {
            alert('Cet échantillon a été envoyé et ne peut plus être modifié.');
        } else {
            alert('Erreur lors de la sauvegarde.');
        }
    });
});

$('.send-btn').click(function() {
    if (confirm('Confirmer l\'envoi ? Cela verrouillera la modification.')) {
        const id = $(this).data('id');
        $.post('save_echantillon.php', { id_echantillon: id, action: 'send' }, function(response) {
            if (response.trim() === 'sent') {
                location.reload();
            } else {
                alert('Erreur lors de l\'envoi.');
            }
        });
    }
});
</script>
</body>
</html>