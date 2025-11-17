<?php
session_start();
require 'config.php';

if (!isset($_POST['id_echantillon'])) exit;

$id_echantillon = (int)$_POST['id_echantillon'];

// 1) Infos échantillon + engin
$stmt = $pdo->prepare("
    SELECT e.*, en.nom AS nom_engin
    FROM echantillon e
    LEFT JOIN engin en ON e.idEngin = en.idEngin
    WHERE e.id_echantillon = ?
");
$stmt->execute([$id_echantillon]);
$e = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$e) exit;
?>
<input type="hidden" name="id_echantillon" value="<?= $id_echantillon ?>">
<p><strong>Engin :</strong> <?= htmlspecialchars($e['nom_engin']) ?></p>
<p><strong>Date Prélèvement :</strong> <?= htmlspecialchars($e['date_prelevement']) ?></p>

<?php
// Liste globale de tous les composants (pour les “autres”)
$allComps = $pdo->query("SELECT id_comp, nom FROM composant ORDER BY nom")->fetchAll(PDO::FETCH_ASSOC);

// 2) Produits liés à l’échantillon
$prod_stmt = $pdo->prepare("
    SELECT p.idProduit, p.nom AS nom_produit
    FROM echantillon_produit ep
    JOIN produit p ON ep.idProduit = p.idProduit
    WHERE ep.id_echantillon = ?
");
$prod_stmt->execute([$id_echantillon]);
$produits = $prod_stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($produits as $prod):

    // Composants déjà liés à ce produit (avec seuil)
    $comp_stmt = $pdo->prepare("
        SELECT c.id_comp, c.nom, pc.seuil
        FROM produit_composant pc
        JOIN composant c ON pc.id_comp = c.id_comp
        WHERE pc.idProduit = ?
        ORDER BY c.nom
    ");
    $comp_stmt->execute([$prod['idProduit']]);
    $composants = $comp_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Pour éviter de proposer en “autres” les mêmes composants que ci-dessus
    $idsDeja = array_column($composants, 'id_comp');
?>
    <h5 class="mt-3 text-primary">Produit : <?= htmlspecialchars($prod['nom_produit']) ?></h5>

    <table class="table table-bordered">
        <thead class="table-primary">
            <tr>
                <th>Composant</th>
                <th>Valeur Mesurée</th>
                <th>Seuil</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($composants as $c): ?>
            <tr>
                <td>
                    <?= htmlspecialchars($c['nom']) ?>
                    <input type="hidden" name="id_comp[]" value="<?= (int)$c['id_comp'] ?>">
                    <input type="hidden" name="idProduit[]" value="<?= (int)$prod['idProduit'] ?>">
                </td>
                <td><input type="number" step="0.01" name="valeur[]" class="form-control" placeholder="Entrer valeur"></td>
                <td><input type="number" step="0.01" class="form-control" value="<?= htmlspecialchars($c['seuil']) ?>" disabled></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- AUTRES composants (ajout dynamique) : tableaux PLATS + produit caché -->
    <h6>Ajouter d'autres composants pour ce produit :</h6>
    <div class="mb-2">
        <table class="table table-bordered mb-2 autres-zone" id="autresComposants_<?= (int)$prod['idProduit'] ?>">
            <tbody>
                <tr class="modele">
                    <td style="width:50%">
                        <select name="autre_id_comp[]" class="form-select">
                            <option value="">-- Choisir un composant --</option>
                            <?php foreach ($allComps as $ac): if (in_array($ac['id_comp'], $idsDeja)) continue; ?>
                                <option value="<?= (int)$ac['id_comp'] ?>"><?= htmlspecialchars($ac['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="hidden" name="autre_idProduit[]" value="<?= (int)$prod['idProduit'] ?>">
                    </td>
                    <td style="width:40%">
                        <input type="number" step="0.01" name="autre_valeur[]" class="form-control" placeholder="Valeur">
                    </td>
                    <td style="width:10%">
                        <button type="button" class="btn btn-sm btn-danger remove-row">X</button>
                    </td>
                </tr>
            </tbody>
        </table>
        <button type="button"
                class="btn btn-sm btn-success add-row"
                data-target="#autresComposants_<?= (int)$prod['idProduit'] ?>">+ Ajouter un composant</button>
    </div>
<?php endforeach; ?>

<script>
// Délégation → compatible avec contenu injecté par AJAX
$(document).on('click', '.add-row', function () {
    const $table = $($(this).data('target'));
    const $tpl   = $table.find('tr.modele:first').clone(true);

    // reset
    $tpl.find('select').val('');
    $tpl.find('input[type="number"]').val('');

    // La ligne clonée n'est plus "modèle" (utile si on veut gérer différemment)
    $tpl.removeClass('modele');
    $table.find('tbody').append($tpl);
});

$(document).on('click', '.remove-row', function () {
    const $tbody = $(this).closest('tbody');
    const $rows  = $tbody.find('tr');
    if ($rows.length > 1) {
        $(this).closest('tr').remove();
    } else {
        // s'il n'y a qu'une ligne, on la vide
        const $row = $rows.eq(0);
        $row.find('select').val('');
        $row.find('input[type="number"]').val('');
    }
});
</script>
