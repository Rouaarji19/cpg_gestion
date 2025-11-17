<?php
require 'config.php';
require 'auth.php';

// Récupérer toutes les familles avec est_archive
$stmt = $pdo->query("SELECT id_Famille, nom, est_archive FROM familleEngin ORDER BY id_Famille ASC");
$familles = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$familles) {
    echo "<tr><td colspan='3' class='text-center'>Aucune famille trouvée.</td></tr>";
    exit;
}

foreach ($familles as $famille) {
    // Si famille archivée, on ajoute la classe text-muted et un style d'opacité
    $class = ($famille['est_archive'] == 1) ? 'text-muted' : '';
    $style = ($famille['est_archive'] == 1) ? 'opacity: 0.5;' : '';

    echo "<tr class='$class' style='$style'>";
    echo "<td>" . htmlspecialchars($famille['id_Famille']) . "</td>";
    echo "<td>" . htmlspecialchars($famille['nom']) . "</td>";
    echo "<td class='text-center'>";
    echo "<button class='btn btn-sm btn-primary me-2 edit-famille-btn' 
                data-id='" . htmlspecialchars($famille['id_Famille']) . "' 
                data-nom='" . htmlspecialchars($famille['nom']) . "'>
            <i class='fa fa-edit'></i> Modifier
          </button>";
    echo "<a href='famille.php?deleteFamille=" . urlencode($famille['id_Famille']) . "' 
             class='btn btn-sm btn-danger'
             onclick='return confirm(\"Voulez-vous vraiment archiver cette famille ?\")'>
             <i class='fa fa-trash'></i> Archiver
          </a>";
    echo "</td>";
    echo "</tr>";
}
?>
