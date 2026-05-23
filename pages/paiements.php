<?php
// Récupérer locataires pour liste déroulante
$locataires = $pdo->query('SELECT l.id, l.nom, b.nom AS bien_nom, l.bien_id 
                           FROM locataires l 
                           JOIN biens b ON b.id = l.bien_id
                           ORDER BY l.nom')->fetchAll();

// Enregistrer un paiement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_paiement') {
    $locataireId = (int)($_POST['locataire_id'] ?? 0);
    $mois = trim($_POST['mois'] ?? '');
    $montant = (int)($_POST['montant'] ?? 0);
    $mode = $_POST['mode_paiement'] ?? 'cash';
    $statut = $_POST['statut'] ?? 'paye';
    $payeLe = $_POST['paye_le'] ?? null;

    if ($locataireId > 0 && $mois && $montant > 0) {
        // Récupérer le bien lié au locataire
        $stmtLoc = $pdo->prepare('SELECT bien_id FROM locataires WHERE id = ?');
        $stmtLoc->execute([$locataireId]);
        $loc = $stmtLoc->fetch();
        if ($loc) {
            $bienId = (int)$loc['bien_id'];
            $stmt = $pdo->prepare('INSERT INTO paiements (locataire_id, bien_id, mois, montant, mode_paiement, statut, paye_le) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$locataireId, $bienId, $mois, $montant, $mode, $statut, $payeLe ?: null]);
            $_SESSION['flash'] = 'Paiement enregistré avec succès.';
            header('Location: index.php?page=paiements');
            exit;
        } else {
            $_SESSION['flash'] = 'Locataire introuvable.';
        }
    } else {
        $_SESSION['flash'] = 'Remplissez locataire, mois et montant.';
    }
}

// Liste des paiements
$sql = 'SELECT p.*, l.nom AS locataire_nom, b.nom AS bien_nom 
        FROM paiements p
        JOIN locataires l ON l.id = p.locataire_id
        JOIN biens b ON b.id = p.bien_id
        ORDER BY p.created_at DESC';
$paiements = $pdo->query($sql)->fetchAll();
?>

<div>
    <div class="page-header">
        <h1 class="page-title">Paiements</h1>
        <div class="page-header-actions">
            <input type="text" class="filter-input" placeholder="Rechercher un paiement..." data-table-filter="table-paiements">
        </div>
    </div>

    <form method="post" style="margin-bottom:16px; display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:8px; align-items:flex-end; background:#fff; padding:12px; border-radius:10px; box-shadow:0 6px 16px rgba(15,23,42,0.05);">
        <input type="hidden" name="action" value="add_paiement">
        <div>
            <label style="font-size:12px; color:#4b5563;">Locataire</label>
            <select name="locataire_id" class="filter-input" required>
                <option value="">Sélectionner</option>
                <?php foreach ($locataires as $loc): ?>
                    <option value="<?= (int)$loc['id'] ?>">
                        <?= htmlspecialchars($loc['nom']) ?> – <?= htmlspecialchars($loc['bien_nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Mois (ex: 2026-02)</label>
            <input type="month" name="mois" class="filter-input" required>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Montant (FCFA)</label>
            <input type="number" name="montant" class="filter-input" min="0" required>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Mode de paiement</label>
            <select name="mode_paiement" class="filter-input">
                <option value="cash">Cash</option>
                <option value="mobile_money">Mobile Money</option>
                <option value="carte">Carte</option>
                <option value="virement">Virement</option>
            </select>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Statut</label>
            <select name="statut" class="filter-input">
                <option value="paye">Payé</option>
                <option value="partiel">Partiel</option>
                <option value="en_retard">En retard</option>
            </select>
        </div>
        <div>
            <label style="font-size:12px; color:#4b5563;">Date de paiement</label>
            <input type="date" name="paye_le" class="filter-input">
        </div>
        <div>
            <button type="submit" class="btn-primary">+ Enregistrer un paiement</button>
        </div>
    </form>

    <table class="table" id="table-paiements">
        <thead>
            <tr>
                <th>Locataire</th>
                <th>Bien</th>
                <th>Mois</th>
                <th>Montant</th>
                <th>Mode</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($paiements)): ?>
                <tr><td colspan="6">Aucun paiement enregistré pour le moment.</td></tr>
            <?php else: ?>
                <?php foreach ($paiements as $p): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['locataire_nom']) ?></td>
                        <td><?= htmlspecialchars($p['bien_nom']) ?></td>
                        <td><?= htmlspecialchars($p['mois']) ?></td>
                        <td><?= number_format($p['montant'], 0, ',', ' ') ?> FCFA</td>
                        <td><?= htmlspecialchars(str_replace('_', ' ', ucfirst($p['mode_paiement']))) ?></td>
                        <td>
                            <?php
                            $class = 'status-pill';
                            $label = 'Payé';
                            if ($p['statut'] === 'paye') {
                                $class .= ' status-actif';
                                $label = 'Payé';
                            } elseif ($p['statut'] === 'en_retard') {
                                $class .= ' status-retard';
                                $label = 'En retard';
                            } else {
                                $label = 'Partiel';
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

