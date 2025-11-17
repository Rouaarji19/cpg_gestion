<?php
require 'config.php';
session_start();

if (!isset($_POST['id_echantillon'])) {
    http_response_code(400);
    exit("ID manquant");
}

$id = (int)$_POST['id_echantillon'];

// 🔹 Infos échantillon
$stmt = $pdo->prepare("
    SELECT e.*, en.nom AS nom_engin, u.prenom, u.nom AS nom_user
    FROM echantillon e
    LEFT JOIN engin en ON e.idEngin = en.idEngin
    LEFT JOIN utilisateur u ON e.id_utilisateur = u.id_utilisateur
    WHERE e.id_echantillon = ?
");
$stmt->execute([$id]);
$ech = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ech) {
    exit("Échantillon introuvable");
}

// 🔹 Résultats avec composants
$sql = "
SELECT r.id_resultat, r.valeur, r.date_resultat, c.nom AS nom_composant, pc.seuil, c.type
FROM resultat r
LEFT JOIN composant c ON r.id_comp = c.id_comp
LEFT JOIN echantillon_produit ep ON r.id_echantillon = ep.id_echantillon
LEFT JOIN produit_composant pc 
       ON ep.idProduit = pc.idProduit AND pc.id_comp = r.id_comp
WHERE r.id_echantillon = ?
ORDER BY c.nom
";
$res_stmt = $pdo->prepare($sql);
$res_stmt->execute([$id]);
$res = $res_stmt->fetchAll(PDO::FETCH_ASSOC);

// 🔹 Alertes enregistrées
$alerte_sql = "
SELECT a.id_alerte, a.valeur, a.seuil, a.date_alerte, c.nom AS nom_composant, c.type
FROM alerte a
LEFT JOIN composant c ON a.id_comp = c.id_comp
WHERE a.id_echantillon = ?
ORDER BY c.nom
";
$alert_stmt = $pdo->prepare($alerte_sql);
$alert_stmt->execute([$id]);
$alertes = $alert_stmt->fetchAll(PDO::FETCH_ASSOC);

// 🔹 Variables globales
$hasAlert = false;
$hasContaminants = false;

// Vérifier alertes et contaminants dans résultats
foreach ($res as $r) {
    if ($r['seuil'] !== null && $r['valeur'] > $r['seuil']) {
        $hasAlert = true;
    }
    if (!empty($r['type']) && strtolower($r['type']) === 'contaminants' && $r['valeur'] > 0) {
        $hasContaminants = true;
    }
}

// Vérifier aussi dans la table alerte
foreach ($alertes as $a) {
    $hasAlert = true; // toute entrée dans alerte = dépassement de seuil
    if (!empty($a['type']) && strtolower($a['type']) === 'contaminants' && $a['valeur'] > 0) {
        $hasContaminants = true;
    }
}
?>

<div>
    <h5>Rapport pour l’échantillon #<?= htmlspecialchars($id) ?></h5>
    <p><strong>Engin :</strong> <?= htmlspecialchars($ech['nom_engin']) ?></p>
    <p><strong>Date prélèvement :</strong> <?= htmlspecialchars($ech['date_prelevement']) ?></p>
    <p><strong>Utilisateur :</strong> <?= htmlspecialchars($ech['prenom']." ".$ech['nom_user']) ?></p>
</div>

<hr>

<?php if (empty($res) && empty($alertes)): ?>
    <p>Aucun résultat ni alerte enregistré pour cet échantillon.</p>
<?php else: ?>

    <!-- ✅ Résumé global -->
    <div class="alert <?= ($hasAlert || $hasContaminants) ? 'alert-danger' : 'alert-success' ?>">
        <?php if ($hasAlert): ?>
            ⚠️ Des alertes ont été détectées (valeurs dépassant les seuils).
        <?php endif; ?>
        <?php if ($hasContaminants): ?>
            🚨 Des contaminants ont été détectés dans cet échantillon.
        <?php endif; ?>
        <?php if (!$hasAlert && !$hasContaminants): ?>
            ✅ Aucun problème détecté.
        <?php endif; ?>
    </div>

    <!-- ✅ Résultats -->
    <?php if (!empty($res)): ?>
    <h6>Résultats enregistrés</h6>
    <table class="table table-bordered">
        <thead class="table-primary">
            <tr>
                <th>Composant</th>
                <th>Valeur</th>
                <th>Seuil</th>
                <th>Type</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($res as $r): 
                $alerte = false;
                if ($r['seuil'] !== null && $r['valeur'] > $r['seuil']) $alerte = true;
                if (!empty($r['type']) && strtolower($r['type']) === 'contaminants' && $r['valeur'] > 0) $alerte = true;
            ?>
            <tr class="<?= $alerte ? 'table-danger' : '' ?>">
                <td><?= htmlspecialchars($r['nom_composant']) ?></td>
                <td><?= htmlspecialchars($r['valeur']) ?></td>
                <td><?= $r['seuil'] !== null ? htmlspecialchars($r['seuil']) : '-' ?></td>
                <td><?= htmlspecialchars($r['type'] ?? '-') ?></td>
                <td>
                    <?php if ($alerte): ?>
                        <span class="badge bg-danger">Alerte</span>
                    <?php else: ?>
                        <span class="badge bg-success">OK</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- ✅ Alertes -->
    <?php if (!empty($alertes)): ?>
    <h6>Alertes enregistrées</h6>
    <table class="table table-bordered">
        <thead class="table-danger">
            <tr>
                <th>Composant</th>
                <th>Valeur</th>
                <th>Seuil</th>
                <th>Type</th>
                <th>Date alerte</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($alertes as $a): ?>
            <tr class="table-danger">
                <td><?= htmlspecialchars($a['nom_composant']) ?></td>
                <td><?= htmlspecialchars($a['valeur']) ?></td>
                <td><?= htmlspecialchars($a['seuil']) ?></td>
                <td><?= htmlspecialchars($a['type'] ?? '-') ?></td>
                <td><?= htmlspecialchars($a['date_alerte']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

<?php endif; ?>
