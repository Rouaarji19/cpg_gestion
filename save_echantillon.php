<?php
session_start();
require 'config.php';

if (!isset($_SESSION['id_utilisateur'])) {
    echo 'unauthorized';
    exit();
}

$id_utilisateur = $_SESSION['id_utilisateur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Gestion de l'envoi
    if (isset($_POST['id_echantillon'], $_POST['action']) && $_POST['action'] === 'send') {
        $id_echantillon = $_POST['id_echantillon'];

        $update = $pdo->prepare("UPDATE echantillon SET envoye = 1, date_envoi = NOW() WHERE id_echantillon = ?");
        $update->execute([$id_echantillon]);

        echo 'sent';
        exit();
    }

    // Enregistrement (ajout ou mise à jour)
    if (isset($_POST['date_prelevement'])) { // Seule date_prelevement est obligatoire
        $date_prelevement = $_POST['date_prelevement'];
        $idEngin = !empty($_POST['idEngin']) ? $_POST['idEngin'] : null;
        $produits = $_POST['produits'] ?? [];
        $id_echantillon = $_POST['id_echantillon'] ?? '';
        $code_commande = !empty($_POST['code_commande']) ? $_POST['code_commande'] : null;
        $commentaire = !empty($_POST['commentaire']) ? $_POST['commentaire'] : null;

        // Vérifier qu'il y a au moins un produit
        if (empty($produits)) {
            echo 'no_product';
            exit();
        }

        if ($id_echantillon) {
            // Vérifier si déjà envoyé
            $check = $pdo->prepare("SELECT envoye FROM echantillon WHERE id_echantillon = ?");
            $check->execute([$id_echantillon]);
            if ($check->fetchColumn()) {
                echo 'locked';
                exit();
            }

            // Mise à jour
            $update = $pdo->prepare("
                UPDATE echantillon 
                SET date_prelevement = ?, idEngin = ?, code_commande = ?, commentaire = ? 
                WHERE id_echantillon = ?
            ");
            $update->execute([$date_prelevement, $idEngin, $code_commande, $commentaire, $id_echantillon]);

            // Supprimer anciens produits liés
            $pdo->prepare("DELETE FROM echantillon_produit WHERE id_echantillon = ?")->execute([$id_echantillon]);

            // Réinsérer les produits
            $insert_prod = $pdo->prepare("INSERT INTO echantillon_produit (id_echantillon, idProduit) VALUES (?, ?)");
            foreach ($produits as $idProduit) {
                $insert_prod->execute([$id_echantillon, $idProduit]);
            }

            echo 'updated';
            exit();

        } else {
            // Insertion
            $insert = $pdo->prepare("
                INSERT INTO echantillon (date_prelevement, idEngin, id_utilisateur, code_commande, commentaire)
                VALUES (?, ?, ?, ?, ?)
            ");
            $insert->execute([$date_prelevement, $idEngin, $id_utilisateur, $code_commande, $commentaire]);
            $new_id = $pdo->lastInsertId();

            // Insérer les produits
            $insert_prod = $pdo->prepare("INSERT INTO echantillon_produit (id_echantillon, idProduit) VALUES (?, ?)");
            foreach ($produits as $idProduit) {
                $insert_prod->execute([$new_id, $idProduit]);
            }

            echo 'added';
            exit();
        }
    }
}

echo 'error';
?>
