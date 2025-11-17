<?php
require 'config.php';

if (!isset($_GET['idProduit'])) {
    echo "<div class='text-danger'>Erreur : Aucun produit sélectionné.</div>";
    exit();
}

$idProduit = $_GET['idProduit'];

$stmt = $pdo->prepare("
    SELECT c.nom AS nom_composant, c.type AS type_composant, pc.seuil
    FROM produit_composant pc
    INNER JOIN composant c ON pc.id_comp = c.id_comp
    WHERE pc.idProduit = ? AND c.type != 'contaminants' AND c.type != 'metaux_residus'
    ORDER BY c.type, c.nom
");
$stmt->execute([$idProduit]);
$composants = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($composants) > 0) {
    echo "
    <table class='table table-bordered'>
        <thead class='table-secondary'>
            <tr>
                <th>Nom Composant</th>
                <th>Type</th>
                <th>Seuil</th>
            </tr>
        </thead>
        <tbody>
    ";
    foreach ($composants as $comp) {
        echo "
            <tr>
                <td>" . htmlspecialchars($comp['nom_composant']) . "</td>
                <td>" . htmlspecialchars($comp['type_composant']) . "</td>
                <td>" . htmlspecialchars($comp['seuil']) . "</td>
            </tr>
        ";
    }
    echo "</tbody></table>";
} else {
    echo "<div class='p-3'>Aucun composant (hors contaminants et métaux résidus) pour ce produit.</div>";
}
?>
