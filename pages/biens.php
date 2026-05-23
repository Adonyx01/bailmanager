<?php
// Traitement ajout bien
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_bien') {
    $nom = trim($_POST['nom'] ?? '');
    $adresse = trim($_POST['adresse'] ?? '');
    $loyer = (int)($_POST['loyer_mensuel'] ?? 0);
    $statut = $_POST['statut'] ?? 'disponible';

    if ($nom && $adresse && $loyer > 0) {
        $stmt = $pdo->prepare('INSERT INTO biens (nom, adresse, loyer_mensuel, statut) VALUES (?, ?, ?, ?)');
        $stmt->execute([$nom, $adresse, $loyer, $statut]);
        $_SESSION['flash'] = 'Bien ajouté avec succès.';
        header('Location: index.php?page=biens');
        exit;
    } else {
        $_SESSION['flash'] = 'Veuillez remplir tous les champs obligatoires pour le bien.';
    }
}

// Récupération des biens
$biens = $pdo->query('SELECT * FROM biens ORDER BY created_at DESC')->fetchAll();
?>

<div>
    <div class="page-header">
        <h1 class="page-title">Biens</h1>
        <div class="page-header-actions">
            <input type="text" class="filter-input" placeholder="Rechercher un bien..." data-table-filter="table-biens">
        </div>
    </div>

    <form method="post" style="margin-bottom:16px; display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:8px; align-items:flex-end; background:#fff; padding:12px; border-radius:10px; box-shadow:0 6px 16px rgba(15,23,42,0.05);">
        <input type="hidden" name="action" value="add_bien">
        <div>
            <label style="font-size:12px; color:#4b5563;">Nom du bien</label>
            <input type="text" name="nom" class="filter-input" required>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Adresse</label>
            <input type="text" name="adresse" class="filter-input" required>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Loyer mensuel (FCFA)</label>
            <input type="number" name="loyer_mensuel" class="filter-input" min="0" required>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Statut</label>
            <select name="statut" class="filter-input">
                <option value="disponible">Disponible</option>
                <option value="loue">Loué</option>
                <option value="inactif">Inactif</option>
            </select>
        </div>
        <div>
            <button type="submit" class="btn-primary">+ Ajouter un bien</button>
        </div>
    </form>

    <table class="table" id="table-biens">
        <thead>
            <tr>
                <th>Nom</th>
                <th>Adresse</th>
                <th>Loyer mensuel</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($biens)): ?>
                <tr><td colspan="4">Aucun bien enregistré pour le moment.</td></tr>
            <?php else: ?>
                <?php foreach ($biens as $bien): ?>
                    <tr>
                        <td><?= htmlspecialchars($bien['nom']) ?></td>
                        <td><?= htmlspecialchars($bien['adresse']) ?></td>
                        <td><?= number_format($bien['loyer_mensuel'], 0, ',', ' ') ?> FCFA</td>
                        <td>
                            <?php
                            $class = 'status-pill';
                            $label = $bien['statut'];
                            if ($bien['statut'] === 'loue') {
                                $class .= ' status-actif';
                                $label = 'Loué';
                            } elseif ($bien['statut'] === 'disponible') {
                                $label = 'Disponible';
                            } else {
                                $label = 'Inactif';
                            }
                            ?>
                            <span class="<?= $class ?>"><?= $label ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

