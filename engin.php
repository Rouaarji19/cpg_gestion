<?php 
require 'config.php';
require 'auth.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

$stmt = $pdo->prepare("SELECT type FROM siege WHERE id_siege = ?");
$stmt->execute([$_SESSION['id_siege']]);
$type_siege = $stmt->fetchColumn();

$canManage = in_array($type_siege, ['DMM', 'usine']);

$familles = $pdo->query("SELECT id_Famille, nom FROM familleEngin ORDER BY id_Famille ASC")->fetchAll(PDO::FETCH_ASSOC);
$sieges = $pdo->query("SELECT id_Siege, lib FROM siege ORDER BY id_Siege ASC")->fetchAll(PDO::FETCH_ASSOC);

// Ajouter engin
if ($canManage && isset($_POST['add'])) {
    $stmt = $pdo->prepare("INSERT INTO engin (idEngin, nom, id_Famille, id_Siege, est_archive) VALUES (?, ?, ?, ?, 0)");
    $stmt->execute([$_POST['idEngin'], $_POST['nom'], $_POST['idFamille'], $_POST['idSiege']]);
    header("Location: engin.php");
    exit();
}

// Modifier engin
if ($canManage && isset($_POST['edit'])) {
    $stmt = $pdo->prepare("UPDATE engin SET nom = ?, id_Famille = ?, id_Siege = ? WHERE idEngin = ?");
    $stmt->execute([$_POST['nomEdit'], $_POST['idFamilleEdit'], $_POST['idSiegeEdit'], $_POST['idEnginEdit']]);
    header("Location: engin.php");
    exit();
}

// Archiver engin
if ($canManage && isset($_GET['archive'])) {
    $stmt = $pdo->prepare("UPDATE engin SET est_archive = 1 WHERE idEngin = ?");
    $stmt->execute([$_GET['archive']]);
    header("Location: engin.php");
    exit();
}

// Restaurer engin
if ($canManage && isset($_GET['restore'])) {
    $stmt = $pdo->prepare("UPDATE engin SET est_archive = 0 WHERE idEngin = ?");
    $stmt->execute([$_GET['restore']]);
    header("Location: engin.php");
    exit();
}

//  Recherche d'engins
$params = [];
$query = "
SELECT e.*, f.nom AS nom_famille, s.lib AS nom_siege
FROM engin e
LEFT JOIN familleEngin f ON e.id_Famille = f.id_Famille
LEFT JOIN siege s ON e.id_Siege = s.id_Siege
";

$where = [];
if ($type_siege !== 'DMM') {
    $where[] = "e.id_Siege = ?";
    $params[] = $_SESSION['id_siege'];
}
if (!empty($_GET['search'])) {
    $where[] = "(e.nom LIKE ? OR e.idEngin LIKE ?)";
    $searchTerm = '%' . $_GET['search'] . '%';
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}
if (!empty($where)) {
    $query .= " WHERE " . implode(' AND ', $where);
}
$query .= " ORDER BY e.idEngin ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$engins = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Engins</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="sidebar.css" rel="stylesheet">
    <style>
        .archived {
            color: #999 !important;
            background-color: #f0f0f0 !important;
        }
    </style>
</head>
<body class="bg-light">

<?php include 'sidebar.php'; ?>

<div id="content">
    <div class="container mt-4">
        <h2 class="mb-4">Gestion des Engins</h2>

        <!-- 🔍 Barre de recherche + bouton Ajouter -->
        <div class="d-flex justify-content-between align-items-center mb-3">
            <?php if ($canManage): ?>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fa fa-plus"></i> Ajouter un Engin
            </button>
            <?php endif; ?>

            <form class="d-flex" method="get" style="max-width: 300px;">
                <input type="text" name="search" class="form-control me-2" placeholder="Rechercher un engin..." 
                    value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
                <button type="submit" class="btn btn-outline-primary"><i class="fa fa-search"></i></button>
            </form>
        </div>

        <div class="card">
            <div class="card-header bg-primary text-white">Liste des Engins</div>
            <div class="card-body table-responsive">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID Engin</th>
                            <th>Nom</th>
                            <th>Famille</th>
                            <th>Siège</th>
                            <?php if ($canManage): ?>
                            <th>Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($engins) > 0): ?>
                            <?php foreach ($engins as $e): ?>
                                <tr class="<?= $e['est_archive'] ? 'archived' : '' ?>">
                                    <td><?= htmlspecialchars($e['idEngin']) ?></td>
                                    <td><?= htmlspecialchars($e['nom']) ?></td>
                                    <td><?= htmlspecialchars($e['nom_famille']) ?></td>
                                    <td><?= htmlspecialchars($e['nom_siege']) ?></td>
                                    <?php if ($canManage): ?>
                                    <td>
                                        <?php if (!$e['est_archive']): ?>
                                            <button class="btn btn-primary btn-sm edit-engin-btn"
                                                data-id="<?= htmlspecialchars($e['idEngin']) ?>"
                                                data-nom="<?= htmlspecialchars($e['nom']) ?>"
                                                data-idfamille="<?= htmlspecialchars($e['id_Famille']) ?>"
                                                data-idsiege="<?= htmlspecialchars($e['id_siege']) ?>">
                                                <i class="fa fa-edit"></i> Modifier
                                            </button>
                                            <a href="engin.php?archive=<?= $e['idEngin'] ?>" class="btn btn-secondary btn-sm" onclick="return confirm('Confirmer l\'archivage de cet engin ?')">
                                                <i class="fa fa-archive"></i> Archiver
                                            </a>
                                        <?php else: ?>
                                            <a href="engin.php?restore=<?= $e['idEngin'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Restaurer cet engin ?')">
                                                <i class="fa fa-undo"></i> Restaurer
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="<?= $canManage ? 5 : 4 ?>" class="text-center">Aucun engin trouvé.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal ajout engin -->
<?php if ($canManage): ?>
<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Ajouter un Engin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>ID Engin</label>
                        <input type="text" name="idEngin" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Nom</label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Famille</label>
                        <select name="idFamille" class="form-select" required>
                            <?php foreach ($familles as $famille): ?>
                                <option value="<?= htmlspecialchars($famille['id_Famille']) ?>">
                                    <?= htmlspecialchars($famille['id_Famille'] . " - " . $famille['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Siège</label>
                        <select name="idSiege" class="form-select" required>
                            <?php foreach ($sieges as $siege): ?>
                                <option value="<?= htmlspecialchars($siege['id_Siege']) ?>">
                                    <?= htmlspecialchars($siege['id_Siege'] . " - " . $siege['lib']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="add" class="btn btn-success">Ajouter</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Modal modification engin -->
<?php if ($canManage): ?>
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Modifier un Engin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="idEnginEdit" id="idEnginEdit">
                    <div class="mb-3">
                        <label>Nom</label>
                        <input type="text" name="nomEdit" id="nomEdit" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Famille</label>
                        <select name="idFamilleEdit" id="idFamilleEditSelect" class="form-select" required>
                            <?php foreach ($familles as $famille): ?>
                                <option value="<?= htmlspecialchars($famille['id_Famille']) ?>">
                                    <?= htmlspecialchars($famille['id_Famille'] . " - " . $famille['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Siège</label>
                        <select name="idSiegeEdit" id="idSiegeEditSelect" class="form-select" required>
                            <?php foreach ($sieges as $siege): ?>
                                <option value="<?= htmlspecialchars($siege['id_Siege']) ?>">
                                    <?= htmlspecialchars($siege['id_Siege'] . " - " . $siege['lib']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="edit" class="btn btn-success">Enregistrer</button>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="sidebar.js"></script>
<script>
$(document).ready(function(){
    $('.edit-engin-btn').click(function(){
        const id = $(this).data('id');
        const nom = $(this).data('nom');
        const idFamille = $(this).data('idfamille');
        const idSiege = $(this).data('idsiege');

        $('#idEnginEdit').val(id);
        $('#nomEdit').val(nom);
        $('#idFamilleEditSelect').val(idFamille);
        $('#idSiegeEditSelect').val(idSiege);

        var editModal = new bootstrap.Modal(document.getElementById('editModal'));
        editModal.show();
    });
});
</script>
</body>
</html>
