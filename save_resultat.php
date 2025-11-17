<?php
session_start();
require 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id_echantillon'])) {
    http_response_code(400);
    echo 'bad request';
    exit;
}

$id_echantillon = (int)$_POST['id_echantillon'];

try {
    $pdo->beginTransaction();

    // Vérifier si la colonne "type" existe dans composant
    $hasType = (bool)$pdo->query("SHOW COLUMNS FROM composant LIKE 'type'")->fetch();

    // Upsert resultat
    $upsert = $pdo->prepare("
        INSERT INTO resultat (valeur, date_resultat, id_echantillon, id_comp)
        VALUES (?, NOW(), ?, ?)
        ON DUPLICATE KEY UPDATE valeur = VALUES(valeur), date_resultat = VALUES(date_resultat)
    ");

    // Seuil depuis produit_composant
    $getSeuil = $pdo->prepare("
        SELECT seuil FROM produit_composant
        WHERE idProduit = ? AND id_comp = ? LIMIT 1
    ");

    // Récup type
    $getType = $hasType
        ? $pdo->prepare("SELECT type FROM composant WHERE id_comp = ?")
        : null;

    // Insertion alerte
    $insAlerte = $pdo->prepare("
        INSERT INTO alerte (id_echantillon, id_comp, valeur, seuil, date_alerte)
        VALUES (?, ?, ?, ?, NOW())
    ");

    //------------------------------
    // 1) Composants déjà liés
    //------------------------------
    $idsComp = $_POST['id_comp']   ?? [];
    $valeurs = $_POST['valeur']    ?? [];
    $idsProd = $_POST['idProduit'] ?? [];

    foreach ($idsComp as $i => $id_comp) {
        $id_comp = (int)$id_comp;
        $valStr  = isset($valeurs[$i]) ? trim((string)$valeurs[$i]) : '';
        $idProd  = isset($idsProd[$i]) ? (int)$idsProd[$i] : 0;

        if ($valStr === '') continue;
        $val = (float)$valStr;

        // Sauvegarde resultat
        $upsert->execute([$val, $id_echantillon, $id_comp]);

        // Chercher seuil
        $seuil = null;
        if ($idProd > 0) {
            $getSeuil->execute([$idProd, $id_comp]);
            $s = $getSeuil->fetchColumn();
            if ($s !== false && $s !== null) $seuil = (float)$s;
        }

        // Chercher type
        $type = null;
        if ($hasType) {
            $getType->execute([$id_comp]);
            $type = strtolower(trim((string)$getType->fetchColumn()));
        }

        // Vérification alerte
        $doAlerte = false;
        if ($seuil !== null && $val > $seuil) $doAlerte = true;
        if ($type === 'contaminants') $doAlerte = true;

        if ($doAlerte) {
            $insAlerte->execute([$id_echantillon, $id_comp, $val, $seuil]);
        }
    }

    //------------------------------
    // 2) Autres composants (ajoutés manuellement)
    //------------------------------
    $autre_ids   = $_POST['autre_id_comp']   ?? [];
    $autre_vals  = $_POST['autre_valeur']    ?? [];
    $autre_prods = $_POST['autre_idProduit'] ?? [];

    $count = max(count($autre_ids), count($autre_vals), count($autre_prods));
    for ($i = 0; $i < $count; $i++) {
    $id_comp = isset($autre_ids[$i]) ? (int)$autre_ids[$i] : 0;
    $idProd  = isset($autre_prods[$i]) ? (int)$autre_prods[$i] : 0;
    $valStr  = isset($autre_vals[$i]) ? trim((string)$autre_vals[$i]) : '';

    if ($id_comp <= 0) continue;

    // ✅ Permettre contaminant même sans valeur
    if ($valStr === '' && $hasType) {
        $getType->execute([$id_comp]);
        $typeCheck = strtolower(trim((string)$getType->fetchColumn()));
        if ($typeCheck !== 'contaminants') continue; 
    }

    $val = ($valStr === '') ? null : (float)$valStr;

    // Sauvegarde resultat si valeur donnée
    if ($val !== null) {
        $upsert->execute([$val, $id_echantillon, $id_comp]);
    }

    // Chercher seuil
    $seuil = null;
    if ($idProd > 0) {
        $getSeuil->execute([$idProd, $id_comp]);
        $s = $getSeuil->fetchColumn();
        if ($s !== false && $s !== null) $seuil = (float)$s;
    }

    // Chercher type
    $type = null;
    if ($hasType) {
        $getType->execute([$id_comp]);
        $type = strtolower(trim((string)$getType->fetchColumn()));
    }

    // Vérification alerte
    $doAlerte = false;
    if ($seuil !== null && $val !== null && $val > $seuil) $doAlerte = true;
    if ($type === 'contaminants') $doAlerte = true;

    if ($doAlerte) {
        $insAlerte->execute([$id_echantillon, $id_comp, $val, $seuil]);
    }
}


    $pdo->commit();
    echo 'success';

} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Debug en cas de problème
    // error_log($e->getMessage());
    http_response_code(500);
    echo 'error';
}
