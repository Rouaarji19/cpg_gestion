<?php
session_start();
require 'config.php';

if (!isset($_SESSION['id_utilisateur'])) {
    echo json_encode([]);
    exit();
}

if (isset($_POST['id_echantillon'])) {
    $id_echantillon = $_POST['id_echantillon'];
    $stmt = $pdo->prepare("SELECT idProduit FROM echantillon_produit WHERE id_echantillon = ?");
    $stmt->execute([$id_echantillon]);
    $produits = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo json_encode($produits);
    exit();
}

echo json_encode([]);
?>
