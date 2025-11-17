<?php 
session_start();
require 'config.php';

$error = "";

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $passwd = trim($_POST['passwd']);

    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($passwd, $user['passwd'])) {
        // Stockage utilisateur
        $_SESSION['id_utilisateur'] = $user['id_utilisateur'];
        $_SESSION['nom'] = $user['nom'];
        $_SESSION['prenom'] = $user['prenom'];
        $_SESSION['id_siege'] = $user['id_siege'];
        $_SESSION['email'] = $user['email'];

        // Récupération type et lib siège
        $stmtSiege = $pdo->prepare("SELECT lib, type FROM siege WHERE id_siege = ?");
        $stmtSiege->execute([$user['id_siege']]);
        $siege = $stmtSiege->fetch(PDO::FETCH_ASSOC);

        if ($siege) {
            $_SESSION['siege_type'] = $siege['type'];
            $_SESSION['siege_lib'] = $siege['lib'];
        } else {
            $_SESSION['siege_type'] = null;
            $_SESSION['siege_lib'] = null;
        }

        header("Location: index.php");
        exit();
    } else {
        $error = "Adresse e-mail ou mot de passe incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion - Gestion CPG Gafsa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        body {
            background: linear-gradient(to right, rgb(110, 127, 142), rgba(174, 180, 222, 0.55));
            min-height: 100vh;
        }
        .card {
            border-radius: 15px;
        }
        .login-btn {
            border-radius: 50px;
            transition: background 0.3s, transform 0.2s;
        }
        .login-btn:hover {
            background: #007bff;
            transform: translateY(-2px);
        }
        .logo-img {
            width: 80px;
            height: 80px;
        }
    </style>
</head>
<body class="d-flex justify-content-center align-items-center">

    <div class="card p-4 shadow text-center" style="width: 100%; max-width: 400px;">
        
        <!-- Logo ou Photo -->
        <img src="im1.png" alt="Logo CPG" class="logo-img mx-auto">

        <h3 class="mb-3">Connexion</h3>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" class="text-start">
            <div class="mb-3">
                <label>Adresse e-mail</label>
                <input type="email" name="email" class="form-control" placeholder="Entrez votre e-mail" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>
            <div class="mb-3">
                <label>Mot de passe</label>
                <input type="password" name="passwd" class="form-control" placeholder="Entrez votre mot de passe" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 login-btn">
                <i class="fas fa-sign-in-alt"></i> Se connecter
            </button>
        </form>
    </div>

</body>
</html>
