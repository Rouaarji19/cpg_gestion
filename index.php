<?php
require 'config.php';
require 'auth.php';
// Contrôle d'accès par type de siège
$stmt = $pdo->prepare("SELECT type FROM siege WHERE id_siege = ?");
$stmt->execute([$_SESSION['id_siege']]);
$type_siege = $stmt->fetchColumn();

$types_autorises = ['DMM', 'usine', 'centre_recherche', 'gestion_stock', 'autre'];

if (!in_array($type_siege, $types_autorises)) {
    echo "<h3 class='text-center text-danger mt-5'>⛔ Accès refusé : votre siège (" . htmlspecialchars($type_siege) . ") n'a pas accès à cette page.</h3>";
    exit();
}


// Totaux pour KPI
$totalEngins = $pdo->query("SELECT COUNT(*) FROM engin")->fetchColumn();
$totalFamilles = $pdo->query("SELECT COUNT(*) FROM familleEngin")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn();
$totalEchantillons = $pdo->query("SELECT COUNT(*) FROM echantillon")->fetchColumn();
$totalAlertes = $pdo->query("SELECT COUNT(*) FROM alerte WHERE statut='non_lu'")->fetchColumn();

// Alertes

$grouped = [];
foreach ($alertes as $a) {
    $id = $a['id_echantillon'];
    if (!isset($grouped[$id])) {
        $grouped[$id] = [
            'id_echantillon' => $id,
            'nom_engin' => $a['nom_engin'],
            'date_prelevement' => $a['date_prelevement'],
            'alertes' => []
        ];
    }
    $grouped[$id]['alertes'][] = $a;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Dashboard - Gestion CPG Gafsa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<link href="sidebar.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
body { background-color: #f8f9fa; }
.card-alert { cursor: pointer; transition: transform 0.2s; }
.card-alert:hover { transform: scale(1.02); }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>

<div id="content" class="container py-4">
    <h2 class="text-center mb-4">Tableau de Bord - Gestion CPG Gafsa</h2>

    <!-- KPI -->
    <div class="row text-center mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <i class="fas fa-truck fa-2x"></i>
                    <h5><?= $totalEngins ?></h5>
                    <p>Engins</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <i class="fas fa-layer-group fa-2x"></i>
                    <h5><?= $totalFamilles ?></h5>
                    <p>Familles</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <i class="fas fa-users fa-2x"></i>
                    <h5><?= $totalUsers ?></h5>
                    <p>Utilisateurs</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <i class="fas fa-vial fa-2x"></i>
                    <h5><?= $totalEchantillons ?></h5>
                    <p>Échantillons</p>
                </div>
            </div>
        </div>
        
    </div>

    <!-- Alertes Cards -->
    <h3 class="text-danger text-center mb-3"> Alertes de Risque Détectées</h3>
    <?php if (empty($grouped)): ?>
        <div class="alert alert-success text-center fw-bold">
            ✅ Aucun dépassement détecté, tout est conforme.
        </div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($grouped as $g): ?>
                <div class="col-md-4">
                    <div class="card card-alert shadow-sm border-danger" data-bs-toggle="modal" data-bs-target="#modal<?= $g['id_echantillon'] ?>">
                        <div class="card-body">
                            <h5 class="card-title text-danger">🚨 Alerte Engin: <?= htmlspecialchars($g['nom_engin']) ?></h5>
                            <p class="card-text">
                                <strong>Date Prélèvement :</strong> <?= htmlspecialchars($g['date_prelevement']) ?><br>
                                <strong>Nombre d'alertes :</strong> <?= count($g['alertes']) ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Modal détails -->
                <div class="modal fade" id="modal<?= $g['id_echantillon'] ?>" tabindex="-1">
                    <div class="modal-dialog modal-dialog-scrollable">
                        <div class="modal-content">
                            <div class="modal-header bg-danger text-white">
                                <h5 class="modal-title">Détails des Alertes - Engin: <?= htmlspecialchars($g['nom_engin']) ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <?php foreach ($g['alertes'] as $a): ?>
                                    <div class="alert alert-danger mb-2">
                                        <strong><?= htmlspecialchars($a['nom_composant']) ?></strong><br>
                                        Valeur Mesurée : <span class="fw-bold"><?= htmlspecialchars($a['valeur']) ?></span><br>
                                        Seuil : <?= htmlspecialchars($a['seuil']) ?><br>
                                        Date alerte : <?= htmlspecialchars($a['date_alerte']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="sidebar.js"></script>
<script>
const ctx = document.getElementById('alertesChart').getContext('2d');
new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Alertes non lues', 'Conformes'],
        datasets: [{
            data: [<?= $totalAlertes ?>, <?= $totalEchantillons ?>],
            backgroundColor: ['#dc3545', '#198754']
        }]
    },
    options: {
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>
</body>
</html>
