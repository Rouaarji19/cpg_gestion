<?php
require 'config.php';
require 'auth.php';

// Récupération du type de siège de l'utilisateur connecté
$stmt = $pdo->prepare("SELECT type FROM siege WHERE id_siege = ?");
$stmt->execute([$_SESSION['id_siege']]);
$type_siege = $stmt->fetchColumn();

// Vérifier si l'utilisateur peut gérer les utilisateurs
$canManage = in_array($type_siege, ['DMM', 'usine']);

// Récupération des sièges pour dropdown
$sieges = $pdo->query("SELECT id_Siege, lib, type FROM siege ORDER BY id_Siege ASC")->fetchAll(PDO::FETCH_ASSOC);

$error = "";
$success = "";

// Ajouter un utilisateur (seulement DMM et usine)
if ($canManage && isset($_POST['addUser'])) {
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $passwd = $_POST['passwd'];
    $passwd_confirm = $_POST['passwd_confirm'];
    $id_siege = $_POST['id_siege'];
    $role = $_POST['role'];

    if (empty($nom) || empty($prenom) || empty($email) || empty($passwd) || empty($passwd_confirm) || empty($role)) {
        $error = "Tous les champs sont requis.";
    } elseif ($passwd !== $passwd_confirm) {
        $error = "Les mots de passe ne correspondent pas.";
    } else {
        $hash = password_hash($passwd, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("INSERT INTO utilisateur (nom, prenom, email, passwd, id_siege, role) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$nom, $prenom, $email, $hash, $id_siege, $role]);

        $success = "Utilisateur ajouté avec succès.";
        header("Refresh:1; url=utilisateurs.php");
        exit();
    }
}

// Archiver un utilisateur (seulement DMM et usine)
if ($canManage && isset($_GET['archive'])) {
    $id = $_GET['archive'];
    $stmt = $pdo->prepare("UPDATE utilisateur SET archive = 1 WHERE id_utilisateur = ?");
    $stmt->execute([$id]);

    header("Location: utilisateurs.php");
    exit();
}

// Récupération pour édition
$editUser = null;
if ($canManage && isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$_GET['edit']]);
    $editUser = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Mise à jour utilisateur
if ($canManage && isset($_POST['updateUser'])) {
    $id = $_POST['id_utilisateur'];
    $nom = trim($_POST['nom']);
    $prenom = trim($_POST['prenom']);
    $email = trim($_POST['email']);
    $id_siege = $_POST['id_siege'];
    $role = $_POST['role'];

    $stmt = $pdo->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, email = ?, id_siege = ?, role = ? WHERE id_utilisateur = ?");
    $stmt->execute([$nom, $prenom, $email, $id_siege, $role, $id]);

    $success = "Utilisateur modifié avec succès.";
    header("Location: utilisateurs.php");
    exit;
}

// Récupération des utilisateurs actifs
$utilisateurs = $pdo->query("
    SELECT u.*, s.lib AS siege_lib, s.type AS siege_type 
    FROM utilisateur u 
    JOIN siege s ON u.id_siege = s.id_siege 
    WHERE u.archive = 0
    ORDER BY u.id_utilisateur ASC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Utilisateurs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="sidebar.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'sidebar.php'; ?>
<div id="content">
    <div class="container mt-4">
        <h2 class="mb-4">Gestion des Utilisateurs</h2>

        <?php if ($canManage): ?>
        <button class="btn btn-success mb-3" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="fas fa-user-plus"></i> Ajouter un Utilisateur
        </button>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header bg-primary text-white">Liste des Utilisateurs</div>
            <div class="card-body">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Prénom</th>
                            <th>Email</th>
                            <th>Siège</th>
                            <th>Type Siège</th>
                            <th>Rôle</th>
                            <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($utilisateurs as $user): ?>
                        <tr>
                            <td><?= htmlspecialchars($user['id_utilisateur']) ?></td>
                            <td><?= htmlspecialchars($user['nom']) ?></td>
                            <td><?= htmlspecialchars($user['prenom']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['siege_lib']) ?></td>
                            <td><?= htmlspecialchars($user['siege_type']) ?></td>
                            <td><?= htmlspecialchars($user['role']) ?></td>
                            <?php if ($canManage): ?>
                            <td>
                                <a href="?edit=<?= $user['id_utilisateur'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-edit"></i> Modifier
                                </a>
                                <a href="?archive=<?= $user['id_utilisateur'] ?>" class="btn btn-secondary btn-sm" onclick="return confirm('Archiver cet utilisateur ?');">
                                    <i class="fas fa-box-archive"></i> Archiver
                                </a>
                            </td>
                            <?php endif; ?>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($utilisateurs)): ?>
                            <tr>
                                <td colspan="<?= $canManage ? 8 : 7 ?>" class="text-center">Aucun utilisateur trouvé.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <?php if ($editUser): ?>
                <div class="card mt-4">
                    <div class="card-header bg-warning text-dark">
                        Modifier l'utilisateur : <?= htmlspecialchars($editUser['nom']) ?> <?= htmlspecialchars($editUser['prenom']) ?>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="id_utilisateur" value="<?= $editUser['id_utilisateur'] ?>">
                            <div class="mb-3"><label>Nom</label><input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($editUser['nom']) ?>" required></div>
                            <div class="mb-3"><label>Prénom</label><input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($editUser['prenom']) ?>" required></div>
                            <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" value="<?= htmlspecialchars($editUser['email']) ?>" required></div>
                            <div class="mb-3">
                                <label>Siège</label>
                                <select name="id_siege" class="form-select" required>
                                    <?php foreach ($sieges as $siege): ?>
                                        <option value="<?= $siege['id_Siege'] ?>" <?= $siege['id_Siege'] == $editUser['id_siege'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($siege['lib']) ?> (<?= htmlspecialchars($siege['type']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label>Rôle</label>
                                <select name="role" class="form-select" required>
                                    <option value="echantillionneur siege" <?= $editUser['role']=='echantillionneur siege'?'selected':'' ?>>Echantillonneur</option>
                                    <option value="admin DMM" <?= $editUser['role']=='admin DMM'?'selected':'' ?>>Administrateur DMM</option>
                                    <option value="Consultant" <?= $editUser['role']=='Consultant'?'selected':'' ?>>Consultant</option>
                                    <option value="gestion_stock" <?= $editUser['role']=='gestion_stock'?'selected':'' ?>>Gestion stock</option>
                                    <option value="centre_recherche" <?= $editUser['role']=='centre recherche'?'selected':'' ?>>Centre de recherche</option>
                                </select>
                            </div>
                            <button type="submit" name="updateUser" class="btn btn-success">Enregistrer</button>
                            <a href="utilisateurs.php" class="btn btn-secondary">Annuler</a>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal d'ajout d'utilisateur -->
<?php if ($canManage): ?>
<div class="modal fade" id="addUserModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="post">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title">Ajouter un Utilisateur</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
            <div class="mb-3"><label>Nom</label><input type="text" name="nom" class="form-control" required></div>
            <div class="mb-3"><label>Prénom</label><input type="text" name="prenom" class="form-control" required></div>
            <div class="mb-3"><label>Email</label><input type="email" name="email" class="form-control" required></div>
            <div class="mb-3"><label>Mot de passe</label><input type="password" name="passwd" class="form-control" required></div>
            <div class="mb-3"><label>Confirmer le mot de passe</label><input type="password" name="passwd_confirm" class="form-control" required></div>
            <div class="mb-3">
                <label>Siège</label>
                <select name="id_siege" class="form-select" required>
                    <?php foreach ($sieges as $siege): ?>
                        <option value="<?= htmlspecialchars($siege['id_Siege']) ?>"><?= htmlspecialchars($siege['lib']) ?> (<?= htmlspecialchars($siege['type']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label>Rôle</label>
                <select name="role" class="form-select" required>
                    <option value="echantillionneur siege">Echantillonneur</option>
                    <option value="admin DMM">Administrateur DMM</option>
                    <option value="Consultant">Consultant</option>
                    <option value="gestion_stock">Gestion stock</option>
                </select>
            </div>
        </div>
        <div class="modal-footer">
            <button type="submit" name="addUser" class="btn btn-success"><i class="fas fa-plus"></i> Ajouter</button>
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="sidebar.js"></script>
</body>
</html>
