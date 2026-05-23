<?php
// Récupération des biens pour la liste déroulante
$biens = $pdo->query('SELECT id, nom FROM biens ORDER BY nom')->fetchAll();

// Traitement ajout locataire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_locataire') {
    $nom = trim($_POST['nom'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $bienId = (int)($_POST['bien_id'] ?? 0);
    $loyer = (int)($_POST['loyer_mensuel'] ?? 0);
    $statut = $_POST['statut'] ?? 'actif';

    if ($nom && $bienId > 0 && $loyer > 0) {
        $stmt = $pdo->prepare('INSERT INTO locataires (nom, telephone, email, bien_id, loyer_mensuel, statut) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$nom, $telephone, $email, $bienId, $loyer, $statut]);
        $_SESSION['flash'] = 'Locataire ajouté avec succès.';
        header('Location: index.php?page=locataires');
        exit;
    } else {
        $_SESSION['flash'] = 'Veuillez remplir au minimum nom, bien et loyer.';
    }
}

// Récupération des locataires avec leurs biens
$sql = 'SELECT l.*, b.nom AS bien_nom 
        FROM locataires l 
        JOIN biens b ON b.id = l.bien_id
        ORDER BY l.created_at DESC';
$locataires = $pdo->query($sql)->fetchAll();
?>

<div>
    <div class="page-header">
        <h1 class="page-title">Locataires</h1>
        <div class="page-header-actions">
            <input type="text" class="filter-input" placeholder="Rechercher un locataire..." data-table-filter="table-locataires">
        </div>
    </div>

    <form method="post" style="margin-bottom:16px; display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:8px; align-items:flex-end; background:#fff; padding:12px; border-radius:10px; box-shadow:0 6px 16px rgba(15,23,42,0.05);">
        <input type="hidden" name="action" value="add_locataire">
        <div>
            <label style="font-size:12px; color:#4b5563;">Nom complet</label>
            <input type="text" name="nom" class="filter-input" required>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Téléphone</label>
            <input type="text" name="telephone" class="filter-input">
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Email</label>
            <input type="email" name="email" class="filter-input">
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Bien</label>
            <select name="bien_id" class="filter-input" required>
                <option value="">Sélectionner un bien</option>
                <?php foreach ($biens as $bien): ?>
                    <option value="<?= (int)$bien['id'] ?>"><?= htmlspecialchars($bien['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Loyer mensuel (FCFA)</label>
            <input type="number" name="loyer_mensuel" class="filter-input" min="0" required>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Statut</label>
            <select name="statut" class="filter-input">
                <option value="actif">Actif</option>
                <option value="en_retard">En retard</option>
                <option value="parti">Parti</option>
            </select>
        </div>
        <div>
            <button type="submit" class="btn-primary">+ Ajouter un locataire</button>
        </div>
    </form>

    <table class="table" id="table-locataires">
        <thead>
            <tr>
                <th>Nom</th>
                <th>Bien</th>
                <th>Loyer</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($locataires)): ?>
                <tr><td colspan="4">Aucun locataire enregistré pour le moment.</td></tr>
            <?php else: ?>
                <?php foreach ($locataires as $locataire): ?>
                    <tr>
                        <td><?= htmlspecialchars($locataire['nom']) ?></td>
                        <td><?= htmlspecialchars($locataire['bien_nom']) ?></td>
                        <td><?= number_format($locataire['loyer_mensuel'], 0, ',', ' ') ?> FCFA</td>
                        <td>
                            <?php
                            $class = 'status-pill';
                            $label = 'Actif';
                            if ($locataire['statut'] === 'actif') {
                                $class .= ' status-actif';
                                $label = 'Actif';
                            } elseif ($locataire['statut'] === 'en_retard') {
                                $class .= ' status-retard';
                                $label = 'En retard';
                            } else {
                                $label = 'Parti';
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

