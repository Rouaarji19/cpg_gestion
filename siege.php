<?php
require 'config.php';
require 'auth.php';

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

// 🔹 Récupérer rôle + siège utilisateur connecté
$stmt = $pdo->prepare("
    SELECT u.role, s.type AS type_siege
    FROM utilisateur u
    LEFT JOIN siege s ON u.id_siege = s.id_siege
    WHERE u.id_utilisateur = ?
");
$stmt->execute([$_SESSION['id_utilisateur']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// 🔹 Vérifier si l'utilisateur est admin
$isAdmin = stripos($user['role'] ?? '', 'admin') !== false;

$types = ['autre', 'centre_recherche', 'DMM', 'gestion_stock', 'usine'];

// Ajout siège
if ($isAdmin && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["lib"]) && !isset($_POST["editId"])) {
    $stmt = $pdo->prepare("INSERT INTO siege (lib, type) VALUES (?, ?)");
    $stmt->execute([$_POST["lib"], $_POST["type"]]);
}

// Modification siège
if ($isAdmin && $_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["editId"])) {
    $stmt = $pdo->prepare("UPDATE siege SET lib = ?, type = ? WHERE id_siege = ?");
    $stmt->execute([$_POST["libEdit"], $_POST["typeEdit"], $_POST["editId"]]);
}

// Archiver siège
if ($isAdmin && isset($_GET["archive"])) {
    $stmt = $pdo->prepare("UPDATE siege SET est_archive = 1 WHERE id_siege = ?");
    $stmt->execute([$_GET["archive"]]);
}

// Restaurer siège
if ($isAdmin && isset($_GET["restore"])) {
    $stmt = $pdo->prepare("UPDATE siege SET est_archive = 0 WHERE id_siege = ?");
    $stmt->execute([$_GET["restore"]]);
}

// Liste des sièges (archivés ou non)
$sieges = $pdo->query("SELECT * FROM siege")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <title>Gestion des Sièges</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="sidebar.css" rel="stylesheet" />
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
        <h1 class="mb-4" >Gestion des  Sièges</h1>

        <?php if ($isAdmin): ?>
            <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#addModal">
                <i class="fa fa-plus"></i> Ajouter un siège
            </button>
        <?php endif; ?>

        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>Libellé</th>
                    <th>Type</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sieges as $siege): ?>
                    <tr class="<?= $siege["est_archive"] ? 'archived' : '' ?>">
                        <td><?= htmlspecialchars($siege["lib"]) ?></td>
                        <td><?= htmlspecialchars($siege["type"]) ?></td>
                        <td>
                            <?php if ($isAdmin): ?>
                                <?php if (!$siege["est_archive"]): ?>
                                    <button class="btn btn-sm btn-primary editBtn"
                                            data-id="<?= $siege["id_siege"] ?>"
                                            data-lib="<?= htmlspecialchars($siege["lib"]) ?>"
                                            data-type="<?= htmlspecialchars($siege["type"]) ?>"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editModal">
                                        <i class="fa fa-edit"></i> Modifier
                                    </button>
                                    <a href="?archive=<?= $siege["id_siege"] ?>" class="btn btn-sm btn-secondary"
                                       onclick="return confirm('Archiver ce siège ?')">
                                        <i class="fa fa-archive"></i> Archiver
                                    </a>
                                <?php else: ?>
                                    <a href="?restore=<?= $siege["id_siege"] ?>" class="btn btn-sm btn-success"
                                       onclick="return confirm('Restaurer ce siège ?')">
                                        <i class="fa fa-undo"></i> Restaurer
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Pas d'actions</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Ajout -->
<?php if ($isAdmin): ?>
<div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter un siège</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label>Libellé</label>
                    <input type="text" name="lib" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Type</label>
                    <select name="type" class="form-select" required>
                        <option value="">-- Sélectionner un type --</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= $t ?>"><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Ajouter</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Édition -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="editId" id="editId">
            <div class="modal-header">
                <h5 class="modal-title">Modifier le siège</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label>Libellé</label>
                    <input type="text" name="libEdit" id="libEdit" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Type</label>
                    <select name="typeEdit" id="typeEdit" class="form-select" required>
                        <option value="">-- Sélectionner un type --</option>
                        <?php foreach ($types as $t): ?>
                            <option value="<?= $t ?>"><?= ucfirst($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="sidebar.js"></script>
<script>
    document.querySelectorAll('.editBtn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editId').value = this.dataset.id;
            document.getElementById('libEdit').value = this.dataset.lib;
            document.getElementById('typeEdit').value = this.dataset.type;
        });
    });
</script>
</body>
</html>
