<?php
// profil.php
require 'config.php';
require 'auth.php'; // doit définir $_SESSION['id_utilisateur']

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: login.php");
    exit();
}

$id_user = (int)$_SESSION['id_utilisateur'];
$flash = ['type' => '', 'msg' => ''];

try {
    // Récupération des colonnes pour détecter email / mot de passe si présents
    $colsStmt = $pdo->query("SHOW COLUMNS FROM utilisateur");
    $columns = [];
    while ($c = $colsStmt->fetch(PDO::FETCH_ASSOC)) {
        $columns[] = $c['Field'];
    }

    // Détections heuristiques de noms de colonnes
    $emailField = null;
    foreach (['email', 'mail', 'login', 'username'] as $f) {
        if (in_array($f, $columns)) { $emailField = $f; break; }
    }

    $passwordField = null;
    foreach (['mot_de_passe','motdepasse','password','passwd','pass'] as $f) {
        if (in_array($f, $columns)) { $passwordField = $f; break; }
    }

    // Récupérer l'utilisateur
    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE id_utilisateur = ?");
    $stmt->execute([$id_user]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        throw new Exception("Utilisateur introuvable.");
    }

    // CSRF simple
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    $csrf = $_SESSION['csrf_token'];

    // Traitement du POST (mise à jour profile / mot de passe)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['csrf']) && hash_equals($csrf, $_POST['csrf'])) {
        $action = $_POST['action'];

        if ($action === 'update_profile') {
            $prenom = trim((string)($_POST['prenom'] ?? ''));
            $nom    = trim((string)($_POST['nom'] ?? ''));
            $email  = $emailField ? trim((string)($_POST['email'] ?? '')) : null;

            // validations basiques
            if ($prenom === '' || $nom === '') {
                $flash = ['type' => 'danger', 'msg' => 'Prénom et nom sont requis.'];
            } else {
                $sets = [];
                $params = [];

                $sets[] = 'prenom = ?'; $params[] = $prenom;
                $sets[] = 'nom = ?';    $params[] = $nom;

                if ($emailField !== null) {
                    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        $flash = ['type' => 'danger', 'msg' => 'Email invalide.'];
                    } else {
                        $sets[] = "$emailField = ?";
                        $params[] = $email === '' ? null : $email;
                    }
                }

                if ($flash['type'] === '') {
                    $params[] = $id_user;
                    $sql = "UPDATE utilisateur SET " . implode(', ', $sets) . " WHERE id_utilisateur = ?";
                    $pdo->prepare($sql)->execute($params);

                    // recharger user
                    $stmt->execute([$id_user]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    $flash = ['type' => 'success', 'msg' => 'Profil mis à jour avec succès.'];
                }
            }
        }

        elseif ($action === 'change_password') {
            if ($passwordField === null) {
                $flash = ['type' => 'danger', 'msg' => 'Modification de mot de passe non disponible (colonne manquante).'];
            } else {
                $current = $_POST['current_password'] ?? '';
                $new = $_POST['new_password'] ?? '';
                $new2 = $_POST['new_password2'] ?? '';

                if ($new === '' || $new !== $new2) {
                    $flash = ['type' => 'danger', 'msg' => 'Les nouveaux mots de passe sont vides ou ne correspondent pas.'];
                } else {
                    // si mot de passe existant non vide -> vérifier
                    $storedHash = $user[$passwordField] ?? null;
                    $allow = true;

                    if ($storedHash && $storedHash !== '') {
                        // vérifier current provided
                        if ($current === '') {
                            $allow = false;
                        } else {
                            // essayer password_verify (si hash)
                            if (!password_verify($current, $storedHash)) {
                                $allow = false;
                            }
                        }
                        if (!$allow) {
                            $flash = ['type' => 'danger', 'msg' => 'Mot de passe actuel incorrect.'];
                        }
                    }

                    if ($allow) {
                        // hacher et sauver
                        $hash = password_hash($new, PASSWORD_DEFAULT);
                        $pdo->prepare("UPDATE utilisateur SET $passwordField = ? WHERE id_utilisateur = ?")
                            ->execute([$hash, $id_user]);

                        $flash = ['type' => 'success', 'msg' => 'Mot de passe modifié avec succès.'];
                    }
                }
            }
        }
    }
} catch (Throwable $e) {
    $flash = ['type' => 'danger', 'msg' => 'Erreur: ' . $e->getMessage()];
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mon profil</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<?php include 'sidebar.php'; ?>

<div class="container py-5">
    <div class="row">
        <div class="col-md-4">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Mon profil</h5>
                    <p><strong>Utilisateur ID :</strong> <?= htmlspecialchars($user['id_utilisateur']) ?></p>
                    <p><strong>Nom :</strong> <?= htmlspecialchars($user['nom'] ?? '-') ?></p>
                    <p><strong>Prénom :</strong> <?= htmlspecialchars($user['prenom'] ?? '-') ?></p>
                    <?php if ($emailField): ?>
                        <p><strong>Email :</strong> <?= htmlspecialchars($user[$emailField] ?? '-') ?></p>
                    <?php endif; ?>
                    <?php if (isset($user['id_siege'])): ?>
                        <p><strong>Siège ID :</strong> <?= htmlspecialchars($user['id_siege']) ?></p>
                    <?php endif; ?>
                    <?php if (isset($user['role'])): ?>
                        <p><strong>Rôle :</strong> <?= htmlspecialchars($user['role']) ?></p>
                    <?php endif; ?>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary">Retour</a>
                </div>
            </div>

            <?php if ($flash['msg']): ?>
                <div class="alert alert-<?= $flash['type'] ?>"><?= htmlspecialchars($flash['msg']) ?></div>
            <?php endif; ?>
        </div>

        <div class="col-md-8">
            <div class="card mb-3">
                <div class="card-body">
                    <h5>Modifier le profil</h5>
                    <form method="post" class="mb-3">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="action" value="update_profile">

                        <div class="mb-3">
                            <label class="form-label">Prénom</label>
                            <input class="form-control" name="prenom" required value="<?= htmlspecialchars($user['prenom'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nom</label>
                            <input class="form-control" name="nom" required value="<?= htmlspecialchars($user['nom'] ?? '') ?>">
                        </div>

                        <?php if ($emailField): ?>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input class="form-control" name="email" type="email" value="<?= htmlspecialchars($user[$emailField] ?? '') ?>">
                            </div>
                        <?php endif; ?>

                        <button class="btn btn-primary">Enregistrer</button>
                    </form>

                    <?php if ($passwordField): ?>
                    <hr>
                    <h5>Changer le mot de passe</h5>
                    <form method="post" onsubmit="return checkPwd();">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                        <input type="hidden" name="action" value="change_password">

                        <div class="mb-3">
                            <label class="form-label">Mot de passe actuel</label>
                            <input class="form-control" name="current_password" id="current_password" type="password" placeholder="Laissez vide si pas nécessaire">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Nouveau mot de passe</label>
                            <input class="form-control" name="new_password" id="new_password" type="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirmer nouveau mot de passe</label>
                            <input class="form-control" name="new_password2" id="new_password2" type="password" required>
                        </div>

                        <button class="btn btn-warning">Changer le mot de passe</button>
                    </form>
                    <?php else: ?>
                        <div class="alert alert-info">Changement de mot de passe non disponible (colonne mot de passe absente).</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function checkPwd() {
    const n1 = document.getElementById('new_password').value;
    const n2 = document.getElementById('new_password2').value;
    if (n1 !== n2) {
        alert('Les nouveaux mots de passe ne correspondent pas.');
        return false;
    }
    if (n1.length < 6) {
        if (!confirm('Le mot de passe a moins de 6 caractères — continuer ?')) return false;
    }
    return true;
}
</script>
</body>
</html>
