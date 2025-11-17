<?php
require 'config.php';
require 'auth.php';

ini_set('display_errors', 1);
error_reporting(E_ALL);

if (!isset($_POST['id_echantillon'])) {
    echo "Aucun échantillon sélectionné.";
    exit;
}

$id_echantillon = (int)$_POST['id_echantillon'];

$query = "
SELECT r.valeur, r.date_resultat, c.nom AS nom_composant
FROM resultat r
LEFT JOIN composant c ON r.id_comp = c.id_comp
WHERE r.id_echantillon = ?
ORDER BY c.nom
";
$stmt = $pdo->prepare($query);
$stmt->execute([$id_echantillon]);
$resultats = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (count($resultats) === 0) {
    echo "<p>Aucun résultat enregistré pour cet échantillon.</p>";
    exit;
}

echo '<table class="table table-bordered">';
echo '<thead><tr><th>Composant</th><th>Valeur</th><th>Date résultat</th></tr></thead><tbody>';
foreach ($resultats as $r) {
    echo '<tr>';
    echo '<td>' . htmlspecialchars($r['nom_composant']) . '</td>';
    echo '<td>' . htmlspecialchars($r['valeur']) . '</td>';
    echo '<td>' . htmlspecialchars($r['date_resultat']) . '</td>';
    echo '</tr>';
}
echo '</tbody></table>';
