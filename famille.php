<?php
require 'config.php';
require 'auth.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

// 🔹 Récupérer le rôle et le type de siège de l’utilisateur connecté
$stmt = $pdo->prepare("
    SELECT u.role, s.type AS type_siege
    FROM utilisateur u
    LEFT JOIN siege s ON u.id_siege = s.id_siege
    WHERE u.id_utilisateur = ?
");
$stmt->execute([$_SESSION['id_utilisateur']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 🔹 Vérifier si l’utilisateur est admin
$isAdmin = stripos($user['role'] ?? '', 'admin') !== false;
$type_siege = $user['type_siege'] ?? '';

// Ajouter une famille (autorisé uniquement pour DMM et usine)
if (isset($_POST['addFamille'])) {
    if (in_array($type_siege, ['DMM', 'usine']) || $isAdmin) {
        $idFamille = $_POST['idFamille'];
        $nomFamille = $_POST['nomFamille'];

        $stmt = $pdo->prepare("INSERT INTO familleEngin (id_Famille, nom) VALUES (?, ?)");
        $stmt->execute([$idFamille, $nomFamille]);

        header("Location: famille.php");
        exit();
    } else {
        echo "<div class='alert alert-danger text-center'>⛔ Vous n'avez pas le droit d'ajouter une famille.</div>";
    }
}

// Archiver famille (seul admin)
if (isset($_GET['deleteFamille']) && $isAdmin) {
    $idFamille = $_GET['deleteFamille'];
    $stmt = $pdo->prepare("UPDATE familleEngin SET est_archive = 1 WHERE id_Famille = ?");
    $stmt->execute([$idFamille]);

    header("Location: famille.php");
    exit();
}

// Modifier famille (seul admin)
if (isset($_POST['editFamille']) && $isAdmin) {
    $idFamille = $_POST['idFamilleEdit'];
    $nomFamille = $_POST['nomFamilleEdit'];

    $stmt = $pdo->prepare("UPDATE familleEngin SET nom = ? WHERE id_Famille = ?");
    $stmt->execute([$nomFamille, $idFamille]);

    header("Location: famille.php");
    exit();
}

// Récupérer familles
$familles = $pdo->query("SELECT * FROM familleEngin ORDER BY id_Famille ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Gestion des Familles d'Engins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="sidebar.css" rel="stylesheet" />
</head>
<body class="bg-light">
<?php include 'sidebar.php'; ?>
<div id="content">
    <div class="container mt-4">
        <h2 class="mb-4">Gestion des Familles d'Engins</h2>

        <div class="row mb-3">
            <div class="col-md-6">
                <label>Choisir une Famille :</label>
                <select id="familleSelect" class="form-select">
                    <option value="">-- Sélectionner --</option>
                    <?php foreach ($familles as $famille): ?>
                        <option value="<?= htmlspecialchars($famille['id_Famille']) ?>"><?= htmlspecialchars($famille['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6 d-flex align-items-end flex-wrap gap-2">
                <button id="showAllBtn" class="btn btn-primary">Afficher Tous les Engins</button>
                <?php if (in_array($type_siege, ['DMM', 'usine']) || $isAdmin): ?>
                    <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#addFamilleModal">Ajouter une Famille</button>
                <?php endif; ?>
                <button class="btn btn-info" id="showFamillesBtn">Afficher Familles</button>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-primary text-white">Liste des Engins</div>
            <div class="card-body">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr><th>ID Engin</th><th>Nom</th></tr>
                    </thead>
                    <tbody id="enginTableBody">
                        <tr><td colspan="2" class="text-center">Sélectionnez une famille ou affichez tous les engins.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card mt-4 d-none" id="famillesCard">
            <div class="card-header bg-info text-white">Liste des Familles</div>
            <div class="card-body">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>ID Famille</th>
                            <th>Nom</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($familles as $famille): ?>
                            <tr>
                                <td><?= htmlspecialchars($famille['id_Famille']) ?></td>
                                <td><?= htmlspecialchars($famille['nom']) ?></td>
                                <td class="text-center">
                                    <?php if ($isAdmin): ?>
                                        <button class="btn btn-sm btn-primary edit-famille-btn"
                                                data-id="<?= htmlspecialchars($famille['id_Famille']) ?>"
                                                data-nom="<?= htmlspecialchars($famille['nom']) ?>">
                                            <i class="fa fa-edit"></i> Modifier
                                        </button>
                                        <a href="famille.php?deleteFamille=<?= htmlspecialchars($famille['id_Famille']) ?>"
                                           class="btn btn-sm btn-danger"
                                           onclick="return confirm('Voulez-vous vraiment archiver cette famille ?');">
                                           <i class="fa fa-archive"></i> Archiver
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">Pas d’actions</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal Ajout -->
    <div class="modal fade" id="addFamilleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">Ajouter une Famille</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>ID Famille</label>
                        <input type="text" name="idFamille" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Nom Famille</label>
                        <input type="text" name="nomFamille" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="addFamille" class="btn btn-success">Ajouter</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Édition -->
    <div class="modal fade" id="editFamilleModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" class="modal-content">
                <input type="hidden" name="idFamilleEdit" id="idFamilleEdit">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Modifier Famille</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Nom Famille</label>
                        <input type="text" name="nomFamilleEdit" id="nomFamilleEdit" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="editFamille" class="btn btn-success">Enregistrer</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function(){
    $('#familleSelect').change(function(){
        const idFamille = $(this).val();
        $.get('get_engins_by_famille.php', { id_Famille: idFamille }, function(data){
            $('#enginTableBody').html(data);
        });
    });

    $('#showAllBtn').click(function(){
        $.get('get_engins_by_famille.php', { id_Famille: '' }, function(data){
            $('#enginTableBody').html(data);
        });
    });

    $('#showFamillesBtn').click(function(){
        $('#famillesCard').removeClass('d-none');
    });

    $(document).on('click', '.edit-famille-btn', function(){
        $('#idFamilleEdit').val($(this).data('id'));
        $('#nomFamilleEdit').val($(this).data('nom'));
        var editModal = new bootstrap.Modal(document.getElementById('editFamilleModal'));
        editModal.show();
    });
});
</script>
<script src="sidebar.js"></script>
</body>
</html>
