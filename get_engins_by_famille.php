<?php
require 'config.php';

if (isset($_GET['id_Famille'])) {
    $idFamille = $_GET['id_Famille'];
    $stmt = $pdo->prepare("SELECT * FROM engin WHERE id_Famille = ?");
    $stmt->execute([$idFamille]);
    $engins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($engins) {
        foreach ($engins as $engin) {
            echo "<li>" . htmlspecialchars($engin['idEngin']) . " - " . htmlspecialchars($engin['nom']) . "</li>";
        }
    } else {
        echo "<li>Aucun engin trouvé pour cette famille.</li>";
    }
}
?>
